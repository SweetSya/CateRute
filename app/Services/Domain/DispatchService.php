<?php

namespace App\Services\Domain;

use App\Enums\DailyOrderStatus;
use App\Enums\DeliverySourceType;
use App\Enums\DeliveryStatus;
use App\Enums\DispatchBatchStatus;
use App\Enums\DispatchZoneStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\Delivery;
use App\Models\DietaryTag;
use App\Models\DispatchBatch;
use App\Models\DispatchZone;
use App\Models\SubscriptionTimeSlot;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Reusable\RoutingEngineService;
use App\Services\Reusable\TenantContextService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
        private readonly RoutingEngineService $routingEngine,
    ) {}

    /**
     * Load or sync the dispatch batch for (date, time_slot) with all zones and deliveries eager-loaded.
     */
    public function getBatchWithZones(CarbonInterface $date, TimeSlot $timeSlot): DispatchBatch
    {
        $batch = $this->syncBatchDeliveries($date, $timeSlot);

        return $this->loadBatchRelations($batch);
    }

    /**
     * Find or create a dispatch batch for (kitchen, date, time_slot) and synchronize
     * active subscriptions and/or confirmed daily orders into the unified deliveries table.
     */
    public function syncBatchDeliveries(CarbonInterface $date, TimeSlot $timeSlot): DispatchBatch
    {
        $kitchen = $this->tenantContext->kitchen();
        $dateString = Carbon::instance($date)->toDateString();
        $isoWeekday = Carbon::instance($date)->dayOfWeekIso;

        return DB::transaction(function () use ($kitchen, $timeSlot, $dateString, $isoWeekday): DispatchBatch {
            $batch = DispatchBatch::query()
                ->where('kitchen_id', $kitchen->id)
                ->whereDate('dispatch_date', $dateString)
                ->where('time_slot_id', $timeSlot->id)
                ->first();

            if (! $batch instanceof DispatchBatch) {
                $batch = DispatchBatch::query()->create([
                    'kitchen_id' => $kitchen->id,
                    'time_slot_id' => $timeSlot->id,
                    'dispatch_date' => $dateString,
                    'status' => DispatchBatchStatus::Draft,
                    'hub_latitude' => $kitchen->latitude ?? -6.2087634,
                    'hub_longitude' => $kitchen->longitude ?? 106.8455990,
                    'max_boxes_per_zone' => $kitchen->default_max_boxes_per_zone,
                    'max_stops_per_zone' => $kitchen->default_max_stops_per_zone,
                    'max_cluster_radius_km' => $kitchen->default_max_cluster_radius_km,
                ]);
            }

            if ($this->isBatchImmutable($batch)) {
                return $batch->load(['timeSlot']);
            }

            $activeSubSlotIds = [];
            $activeDailyOrderIds = [];

            if ($kitchen->order_mode->supportsSubscriptions()) {
                $eligibleSubSlots = SubscriptionTimeSlot::query()
                    ->with(['subscription.customer.dietaryTags'])
                    ->where('time_slot_id', $timeSlot->id)
                    ->where('is_active', true)
                    ->whereDate('start_date', '<=', $dateString)
                    ->whereDate('end_date', '>=', $dateString)
                    ->whereHas('subscription', function ($query): void {
                        $query->where('status', SubscriptionStatus::Active->value)
                            ->whereHas('customer', function ($customerQuery): void {
                                $customerQuery->where('is_active', true);
                            });
                    })
                    ->whereDoesntHave('skips', function ($skipQuery) use ($dateString): void {
                        $skipQuery->whereDate('skip_date', $dateString);
                    })
                    ->get();

                foreach ($eligibleSubSlots as $subSlot) {
                    $subscription = $subSlot->subscription;

                    if ($subscription === null || ! in_array($isoWeekday, $subscription->operating_days, true)) {
                        continue;
                    }

                    $customer = $subscription->customer;

                    if (! $customer instanceof Customer) {
                        continue;
                    }

                    $activeSubSlotIds[] = $subSlot->id;

                    /** @var array<int, string> $tagNames */
                    $tagNames = $customer->dietaryTags
                        ->pluck('name')
                        ->map(static fn (mixed $name): string => (string) $name)
                        ->values()
                        ->all();

                    $dietaryNotes = $customer->dietary_notes;
                    $isStandard = $tagNames === [] && ($dietaryNotes === null || trim($dietaryNotes) === '');

                    Delivery::query()->updateOrCreate(
                        [
                            'dispatch_batch_id' => $batch->id,
                            'subscription_time_slot_id' => $subSlot->id,
                        ],
                        [
                            'kitchen_id' => $kitchen->id,
                            'customer_id' => $customer->id,
                            'source_type' => DeliverySourceType::Subscription,
                            'subscription_id' => $subscription->id,
                            'daily_order_id' => null,
                            'time_slot_id' => $timeSlot->id,
                            'delivery_date' => $dateString,
                            'menu_name_snapshot' => null,
                            'portions' => $subSlot->portions,
                            'is_standard_menu' => $isStandard,
                            'dietary_tags_snapshot' => $tagNames !== [] ? $tagNames : null,
                            'dietary_notes_snapshot' => $dietaryNotes,
                            'customer_name_snapshot' => $customer->name,
                            'customer_phone_snapshot' => $customer->phone,
                            'address_snapshot' => $customer->address,
                            'short_address_snapshot' => $customer->short_address,
                            'landmark_snapshot' => $customer->landmark,
                            'latitude' => $customer->latitude,
                            'longitude' => $customer->longitude,
                            'status' => DeliveryStatus::Scheduled,
                        ],
                    );
                }
            }

            $staleSubQuery = Delivery::query()
                ->where('dispatch_batch_id', $batch->id)
                ->where('source_type', DeliverySourceType::Subscription->value);

            if ($activeSubSlotIds !== []) {
                $staleSubQuery->whereNotIn('subscription_time_slot_id', $activeSubSlotIds);
            }

            $staleSubQuery->delete();

            if ($kitchen->order_mode->supportsDailyOrders()) {
                $confirmedOrders = DailyOrder::query()
                    ->with(['customer', 'dietaryTags'])
                    ->whereDate('order_date', $dateString)
                    ->where('time_slot_id', $timeSlot->id)
                    ->where('status', DailyOrderStatus::Confirmed->value)
                    ->get();

                foreach ($confirmedOrders as $order) {
                    $customer = $order->customer;

                    if (! $customer instanceof Customer) {
                        continue;
                    }

                    $activeDailyOrderIds[] = $order->id;

                    /** @var array<int, string> $tagNames */
                    $tagNames = $order->dietaryTags
                        ->map(static fn (DietaryTag $tag): string => $tag->name)
                        ->values()
                        ->all();

                    $dietaryNotes = $order->dietary_notes;
                    $isStandard = $tagNames === [] && ($dietaryNotes === null || trim($dietaryNotes) === '');

                    $address = $order->address_override ?: $customer->address;
                    $shortAddress = $order->short_address_override
                        ?: ($order->address_override ? mb_substr($order->address_override, 0, 120) : $customer->short_address);
                    $landmark = $order->landmark_override ?: $customer->landmark;
                    $latitude = $order->latitude_override ?? $customer->latitude;
                    $longitude = $order->longitude_override ?? $customer->longitude;

                    Delivery::query()->updateOrCreate(
                        [
                            'dispatch_batch_id' => $batch->id,
                            'daily_order_id' => $order->id,
                        ],
                        [
                            'kitchen_id' => $kitchen->id,
                            'customer_id' => $customer->id,
                            'source_type' => DeliverySourceType::DailyOrder,
                            'subscription_id' => null,
                            'subscription_time_slot_id' => null,
                            'time_slot_id' => $timeSlot->id,
                            'delivery_date' => $dateString,
                            'menu_name_snapshot' => $order->menu_name,
                            'portions' => $order->portions,
                            'is_standard_menu' => $isStandard,
                            'dietary_tags_snapshot' => $tagNames !== [] ? $tagNames : null,
                            'dietary_notes_snapshot' => $dietaryNotes,
                            'customer_name_snapshot' => $customer->name,
                            'customer_phone_snapshot' => $customer->phone,
                            'address_snapshot' => $address,
                            'short_address_snapshot' => $shortAddress,
                            'landmark_snapshot' => $landmark,
                            'latitude' => $latitude,
                            'longitude' => $longitude,
                            'status' => DeliveryStatus::Scheduled,
                        ],
                    );
                }
            }

            $staleOrderQuery = Delivery::query()
                ->where('dispatch_batch_id', $batch->id)
                ->where('source_type', DeliverySourceType::DailyOrder->value);

            if ($activeDailyOrderIds !== []) {
                $staleOrderQuery->whereNotIn('daily_order_id', $activeDailyOrderIds);
            }

            $staleOrderQuery->delete();

            $activeDeliveries = Delivery::query()
                ->where('dispatch_batch_id', $batch->id)
                ->where('status', '!=', DeliveryStatus::Cancelled->value)
                ->get(['id', 'portions']);

            $batch->update([
                'total_stops' => $activeDeliveries->count(),
                'total_boxes' => (int) $activeDeliveries->sum('portions'),
            ]);

            return $batch->refresh()->load(['timeSlot']);
        });
    }

    /**
     * Run Auto-Zoning (Sweep + Haversine Clustering) and intra-zone route optimization (NN + 2-opt).
     *
     * @param  array{max_boxes_per_zone?: int|null, max_stops_per_zone?: int|null, max_cluster_radius_km?: float|null}  $overrides
     *
     * @throws ValidationException
     */
    public function generateZonesAndRoutes(
        CarbonInterface $date,
        TimeSlot $timeSlot,
        array $overrides = [],
    ): DispatchBatch {
        $batch = $this->syncBatchDeliveries($date, $timeSlot);
        $this->assertBatchMutable($batch);

        $kitchen = $this->tenantContext->kitchen();
        $hubLat = (float) ($kitchen->latitude ?? $batch->hub_latitude);
        $hubLng = (float) ($kitchen->longitude ?? $batch->hub_longitude);
        $maxBoxes = (int) ($overrides['max_boxes_per_zone'] ?? $kitchen->default_max_boxes_per_zone);
        $maxStops = (int) ($overrides['max_stops_per_zone'] ?? $kitchen->default_max_stops_per_zone);
        $maxRadius = (float) ($overrides['max_cluster_radius_km'] ?? $kitchen->default_max_cluster_radius_km);

        $deliveries = Delivery::query()
            ->where('dispatch_batch_id', $batch->id)
            ->where('status', '!=', DeliveryStatus::Cancelled->value)
            ->get();

        if ($deliveries->isEmpty()) {
            throw ValidationException::withMessages([
                'batch' => 'Tidak ada pesanan aktif untuk digenerate pada tanggal dan kloter ini.',
            ]);
        }

        $points = $deliveries->map(static fn (Delivery $d): array => [
            'id' => $d->id,
            'latitude' => (float) $d->latitude,
            'longitude' => (float) $d->longitude,
            'portions' => $d->portions,
        ])->values()->all();

        $computedZones = $this->routingEngine->buildZonesAndRoutes(
            hubLat: $hubLat,
            hubLng: $hubLng,
            points: $points,
            maxBoxesPerZone: $maxBoxes,
            maxStopsPerZone: $maxStops,
            maxClusterRadiusKm: $maxRadius,
        );

        return DB::transaction(function () use ($batch, $kitchen, $hubLat, $hubLng, $maxBoxes, $maxStops, $maxRadius, $computedZones): DispatchBatch {
            // Reset existing zones on this mutable batch
            Delivery::query()
                ->where('dispatch_batch_id', $batch->id)
                ->update([
                    'dispatch_zone_id' => null,
                    'sequence_number' => null,
                    'polar_angle_deg' => null,
                    'distance_from_prev_km' => null,
                ]);

            DispatchZone::query()
                ->where('dispatch_batch_id', $batch->id)
                ->delete();

            foreach ($computedZones as $zoneData) {
                $zone = DispatchZone::query()->create([
                    'kitchen_id' => $kitchen->id,
                    'dispatch_batch_id' => $batch->id,
                    'courier_id' => null,
                    'zone_number' => $zoneData['zone_number'],
                    'zone_code' => $zoneData['zone_code'],
                    'total_stops' => $zoneData['total_stops'],
                    'total_boxes' => $zoneData['total_boxes'],
                    'delivered_stops' => 0,
                    'estimated_distance_km' => $zoneData['estimated_distance_km'],
                    'is_manually_adjusted' => false,
                    'status' => DispatchZoneStatus::Pending,
                ]);

                foreach ($zoneData['stops'] as $stop) {
                    Delivery::query()
                        ->where('id', $stop['id'])
                        ->where('dispatch_batch_id', $batch->id)
                        ->update([
                            'dispatch_zone_id' => $zone->id,
                            'sequence_number' => $stop['sequence_number'],
                            'polar_angle_deg' => $stop['polar_angle_deg'],
                            'distance_from_prev_km' => $stop['distance_from_prev_km'],
                        ]);
                }
            }

            $batch->update([
                'hub_latitude' => $hubLat,
                'hub_longitude' => $hubLng,
                'max_boxes_per_zone' => $maxBoxes,
                'max_stops_per_zone' => $maxStops,
                'max_cluster_radius_km' => $maxRadius,
                'total_zones' => count($computedZones),
                'status' => DispatchBatchStatus::Zoned,
                'generated_at' => now(),
            ]);

            return $this->loadBatchRelations($batch->refresh());
        });
    }

    /**
     * Assign or clear a courier on a dispatch zone.
     *
     * @throws ValidationException
     */
    public function assignCourier(DispatchZone $zone, ?int $courierId): DispatchBatch
    {
        /** @var DispatchBatch $batch */
        $batch = $zone->batch()->firstOrFail();

        if ($batch->status === DispatchBatchStatus::Completed) {
            throw ValidationException::withMessages([
                'courier_id' => 'Batch pengantaran sudah selesai dan tidak dapat diubah.',
            ]);
        }

        $zone->update([
            'courier_id' => $courierId,
            'status' => $courierId !== null ? DispatchZoneStatus::Assigned : DispatchZoneStatus::Pending,
        ]);

        return $this->loadBatchRelations($batch->refresh());
    }

    /**
     * Manually reorder deliveries inside a single zone (drag-and-drop override).
     *
     * @param  array<int, int>  $deliveryIds
     *
     * @throws ValidationException
     */
    public function reorderZoneStops(DispatchZone $zone, array $deliveryIds): DispatchBatch
    {
        /** @var DispatchBatch $batch */
        $batch = $zone->batch()->firstOrFail();
        $this->assertBatchMutable($batch);

        $existingIds = $zone->deliveries()->pluck('id')->all();
        sort($existingIds);
        $incomingSorted = array_map('intval', $deliveryIds);
        sort($incomingSorted);

        if ($existingIds !== $incomingSorted) {
            throw ValidationException::withMessages([
                'delivery_ids' => 'Daftar urutan titik tidak sesuai dengan isi zona ini.',
            ]);
        }

        return DB::transaction(function () use ($zone, $batch, $deliveryIds): DispatchBatch {
            foreach (array_values($deliveryIds) as $index => $deliveryId) {
                Delivery::query()
                    ->where('id', (int) $deliveryId)
                    ->where('dispatch_zone_id', $zone->id)
                    ->update(['sequence_number' => $index + 1]);
            }

            $this->recalculateZoneMetrics($zone, $batch, markManual: true);

            return $this->loadBatchRelations($batch->refresh());
        });
    }

    /**
     * Move a delivery to another zone within the same dispatch batch.
     *
     * @throws ValidationException
     */
    public function moveDeliveryToZone(Delivery $delivery, DispatchZone $targetZone): DispatchBatch
    {
        /** @var DispatchBatch $batch */
        $batch = $targetZone->batch()->firstOrFail();
        $this->assertBatchMutable($batch);

        if ($delivery->dispatch_batch_id !== $batch->id) {
            throw ValidationException::withMessages([
                'target_zone_id' => 'Zona tujuan harus berada pada batch kloter yang sama.',
            ]);
        }

        $sourceZoneId = $delivery->dispatch_zone_id;

        if ($sourceZoneId === $targetZone->id) {
            return $this->loadBatchRelations($batch);
        }

        return DB::transaction(function () use ($delivery, $targetZone, $sourceZoneId, $batch): DispatchBatch {
            $nextSeq = ((int) $targetZone->deliveries()->max('sequence_number')) + 1;

            $delivery->update([
                'dispatch_zone_id' => $targetZone->id,
                'sequence_number' => $nextSeq,
            ]);

            $this->recalculateZoneMetrics($targetZone, $batch, markManual: true);

            if ($sourceZoneId !== null) {
                $sourceZone = DispatchZone::query()->find($sourceZoneId);

                if ($sourceZone instanceof DispatchZone) {
                    $this->recalculateZoneMetrics($sourceZone, $batch, markManual: true);
                }
            }

            return $this->loadBatchRelations($batch->refresh());
        });
    }

    /**
     * Lock a zoned dispatch batch so labels can be printed and couriers can start deliveries.
     *
     * @throws ValidationException
     */
    public function lockBatch(DispatchBatch $batch, User $actor): DispatchBatch
    {
        if ($batch->status !== DispatchBatchStatus::Zoned) {
            throw ValidationException::withMessages([
                'batch' => 'Rute hanya dapat dikunci setelah Auto-Zoning dijalankan (status Zoned).',
            ]);
        }

        $hasZones = $batch->zones()->where('total_stops', '>', 0)->exists();

        if (! $hasZones) {
            throw ValidationException::withMessages([
                'batch' => 'Belum ada zona aktif untuk dikunci.',
            ]);
        }

        $batch->update([
            'status' => DispatchBatchStatus::Locked,
            'locked_at' => now(),
            'locked_by' => $actor->id,
        ]);

        return $this->loadBatchRelations($batch->refresh());
    }

    /**
     * Unlock a locked batch before any courier marks a delivery completed.
     *
     * @throws ValidationException
     */
    public function unlockBatch(DispatchBatch $batch): DispatchBatch
    {
        if ($batch->status !== DispatchBatchStatus::Locked) {
            throw ValidationException::withMessages([
                'batch' => 'Hanya rute berstatus Terkunci (belum berjalan) yang dapat dibuka kembali.',
            ]);
        }

        $hasDelivered = $batch->deliveries()
            ->where('status', DeliveryStatus::Delivered->value)
            ->exists();

        if ($hasDelivered) {
            throw ValidationException::withMessages([
                'batch' => 'Rute tidak dapat dibuka kembali karena sudah ada pengiriman yang selesai.',
            ]);
        }

        $batch->update([
            'status' => DispatchBatchStatus::Zoned,
            'locked_at' => null,
            'locked_by' => null,
        ]);

        return $this->loadBatchRelations($batch->refresh());
    }

    private function recalculateZoneMetrics(DispatchZone $zone, DispatchBatch $batch, bool $markManual = false): void
    {
        $deliveries = $zone->deliveries()
            ->where('status', '!=', DeliveryStatus::Cancelled->value)
            ->orderBy('sequence_number')
            ->orderBy('id')
            ->get();

        $orderedStops = $deliveries->map(static fn (Delivery $d): array => [
            'id' => $d->id,
            'latitude' => (float) $d->latitude,
            'longitude' => (float) $d->longitude,
        ])->values()->all();

        $measurement = $this->routingEngine->measureRoute(
            (float) $batch->hub_latitude,
            (float) $batch->hub_longitude,
            $orderedStops,
        );

        foreach ($deliveries->values() as $idx => $delivery) {
            $delivery->update([
                'sequence_number' => $idx + 1,
                'distance_from_prev_km' => $measurement['leg_distances'][$delivery->id] ?? 0.0,
            ]);
        }

        $zone->update([
            'total_stops' => $deliveries->count(),
            'total_boxes' => (int) $deliveries->sum('portions'),
            'estimated_distance_km' => $measurement['total_distance_km'],
            'is_manually_adjusted' => $markManual ? true : $zone->is_manually_adjusted,
        ]);
    }

    private function isBatchImmutable(DispatchBatch $batch): bool
    {
        return in_array($batch->status, [
            DispatchBatchStatus::Locked,
            DispatchBatchStatus::InProgress,
            DispatchBatchStatus::Completed,
        ], true);
    }

    /**
     * @throws ValidationException
     */
    private function assertBatchMutable(DispatchBatch $batch): void
    {
        if ($this->isBatchImmutable($batch)) {
            throw ValidationException::withMessages([
                'batch' => 'Rute kloter ini sudah dikunci. Buka kunci terlebih dahulu jika ingin mengubah rute.',
            ]);
        }
    }

    private function loadBatchRelations(DispatchBatch $batch): DispatchBatch
    {
        return $batch->load([
            'timeSlot',
            'lockedByUser',
            'zones.courier',
            'zones.deliveries.customer',
            'deliveries' => function ($query): void {
                $query->whereNull('dispatch_zone_id')->orderBy('customer_name_snapshot');
            },
        ]);
    }
}
