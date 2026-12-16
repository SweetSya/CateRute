<?php

namespace App\Services\Domain;

use App\Enums\DailyOrderStatus;
use App\Enums\DeliveryStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\Delivery;
use App\Models\DispatchBatch;
use App\Models\DispatchZone;
use App\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * Build live operational overview & per-slot / per-zone delivery progress for the authenticated kitchen.
     *
     * @return array<string, mixed>
     */
    public function getOverview(CarbonInterface $date): array
    {
        $dateString = Carbon::instance($date)->toDateString();

        $batches = DispatchBatch::query()
            ->with(['timeSlot', 'zones.courier'])
            ->whereDate('dispatch_date', $dateString)
            ->orderBy('time_slot_id')
            ->get();

        $totalBoxes = (int) $batches->sum('total_boxes');
        $totalStops = (int) $batches->sum('total_stops');
        $totalZones = (int) $batches->sum('total_zones');

        $deliveredStops = Delivery::query()
            ->whereDate('delivery_date', $dateString)
            ->where('status', DeliveryStatus::Delivered->value)
            ->count();

        $assignedCourierIds = [];
        $batchSummaries = [];

        foreach ($batches as $batch) {
            $batchDelivered = 0;
            $zonesData = [];

            foreach ($batch->zones as $zone) {
                /** @var DispatchZone $zone */
                $batchDelivered += $zone->delivered_stops;

                if ($zone->courier_id !== null) {
                    $assignedCourierIds[$zone->courier_id] = true;
                }

                $pct = $zone->total_stops > 0
                    ? (int) round(($zone->delivered_stops / $zone->total_stops) * 100)
                    : 0;

                $courier = $zone->courier;

                $zonesData[] = [
                    'id' => $zone->id,
                    'zone_code' => $zone->zone_code,
                    'courier_name' => $courier !== null ? $courier->name : 'Belum ditugaskan',
                    'courier_code' => $courier?->courier_code,
                    'total_stops' => $zone->total_stops,
                    'total_boxes' => $zone->total_boxes,
                    'delivered_stops' => $zone->delivered_stops,
                    'progress_percent' => $pct,
                    'status' => $zone->status->value,
                ];
            }

            $batchPct = $batch->total_stops > 0
                ? (int) round(($batchDelivered / $batch->total_stops) * 100)
                : 0;

            $timeSlot = $batch->timeSlot;

            $batchSummaries[] = [
                'id' => $batch->id,
                'time_slot_id' => $batch->time_slot_id,
                'time_slot_code' => $timeSlot !== null ? $timeSlot->code : '-',
                'time_slot_name' => $timeSlot !== null ? $timeSlot->name : '-',
                'time_range' => $timeSlot !== null
                    ? substr($timeSlot->start_time, 0, 5).'–'.substr($timeSlot->end_time, 0, 5)
                    : '-',
                'status' => $batch->status->value,
                'total_zones' => $batch->total_zones,
                'total_stops' => $batch->total_stops,
                'total_boxes' => $batch->total_boxes,
                'delivered_stops' => $batchDelivered,
                'progress_percent' => $batchPct,
                'zones' => $zonesData,
            ];
        }

        return [
            'date' => $dateString,
            'metrics' => [
                'total_boxes' => $totalBoxes,
                'total_stops' => $totalStops,
                'delivered_stops' => $deliveredStops,
                'total_zones' => $totalZones,
                'active_couriers' => count($assignedCourierIds),
                'active_customers' => Customer::query()->where('is_active', true)->count(),
                'active_subscriptions' => Subscription::query()->where('status', SubscriptionStatus::Active->value)->count(),
                'confirmed_daily_orders' => DailyOrder::query()
                    ->whereDate('order_date', $dateString)
                    ->where('status', DailyOrderStatus::Confirmed->value)
                    ->count(),
            ],
            'batches' => $batchSummaries,
        ];
    }
}
