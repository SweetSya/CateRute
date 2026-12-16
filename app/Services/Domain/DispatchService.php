<?php

namespace App\Services\Domain;

use App\Enums\DailyOrderStatus;
use App\Enums\DeliverySourceType;
use App\Enums\DeliveryStatus;
use App\Enums\DispatchBatchStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\Delivery;
use App\Models\DietaryTag;
use App\Models\DispatchBatch;
use App\Models\SubscriptionTimeSlot;
use App\Models\TimeSlot;
use App\Services\Reusable\TenantContextService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DispatchService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
    ) {}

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

            if (in_array($batch->status, [
                DispatchBatchStatus::Locked,
                DispatchBatchStatus::InProgress,
                DispatchBatchStatus::Completed,
            ], true)) {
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

            // Clean up stale subscription deliveries (skipped, paused, or mode changed)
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

            // Clean up stale daily_order deliveries (cancelled, pending, or mode changed)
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
}
