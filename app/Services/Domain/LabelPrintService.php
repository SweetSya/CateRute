<?php

namespace App\Services\Domain;

use App\Enums\DeliveryStatus;
use App\Enums\DispatchBatchStatus;
use App\Models\DispatchBatch;
use App\Models\TimeSlot;
use App\Services\Reusable\TenantContextService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class LabelPrintService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
    ) {}

    /**
     * Build route-synced sticker labels for a locked dispatch batch.
     *
     * @return array<string, mixed>
     */
    public function getPrintableLabels(
        CarbonInterface $date,
        TimeSlot $timeSlot,
        ?int $zoneId = null,
        bool $reverseOrder = false,
        bool $expandPerBox = false,
    ): array {
        $kitchen = $this->tenantContext->kitchen();
        $dateString = Carbon::instance($date)->toDateString();

        $batch = DispatchBatch::query()
            ->with(['timeSlot', 'zones.courier', 'zones.deliveries'])
            ->whereDate('dispatch_date', $dateString)
            ->where('time_slot_id', $timeSlot->id)
            ->first();

        $isPrintable = $batch instanceof DispatchBatch && in_array($batch->status, [
            DispatchBatchStatus::Locked,
            DispatchBatchStatus::InProgress,
            DispatchBatchStatus::Completed,
        ], true);

        if (! $isPrintable) {
            return [
                'is_printable' => false,
                'batch_status' => $batch?->status->value ?? 'none',
                'default_format' => $kitchen->default_label_format->value,
                'kitchen_name' => $kitchen->name,
                'zones' => [],
                'labels' => [],
            ];
        }

        $zones = $batch->zones
            ->when($zoneId !== null, fn ($col) => $col->where('id', $zoneId))
            ->sortBy('zone_number')
            ->values();

        $labels = [];

        foreach ($zones as $zone) {
            $courier = $zone->courier;
            $courierCode = $courier !== null
                ? ($courier->courier_code ?: $courier->name)
                : 'UNASSIGNED';
            $deliveries = $zone->deliveries
                ->where('status', '!=', DeliveryStatus::Cancelled->value)
                ->sortBy('sequence_number');

            if ($reverseOrder) {
                $deliveries = $deliveries->reverse();
            }

            foreach ($deliveries->values() as $delivery) {
                $seqPadded = str_pad((string) ($delivery->sequence_number ?? 0), 2, '0', STR_PAD_LEFT);
                $headerCode = "{$timeSlot->code} | {$zone->zone_code} | {$courierCode} #{$seqPadded}";
                $copies = $expandPerBox ? max(1, $delivery->portions) : 1;

                for ($boxIdx = 1; $boxIdx <= $copies; $boxIdx++) {
                    $labels[] = [
                        'key' => "{$delivery->id}-{$boxIdx}",
                        'delivery_id' => $delivery->id,
                        'header_code' => $headerCode,
                        'time_slot_code' => $timeSlot->code,
                        'zone_code' => $zone->zone_code,
                        'courier_code' => $courierCode,
                        'sequence_number' => $delivery->sequence_number,
                        'customer_name' => $delivery->customer_name_snapshot,
                        'customer_phone' => $delivery->customer_phone_snapshot,
                        'short_address' => $delivery->short_address_snapshot ?: $delivery->address_snapshot,
                        'landmark' => $delivery->landmark_snapshot,
                        'menu_name' => $delivery->menu_name_snapshot,
                        'portions' => $delivery->portions,
                        'box_label' => $expandPerBox && $delivery->portions > 1
                            ? "Kotak {$boxIdx}/{$delivery->portions}"
                            : "{$delivery->portions} Kotak",
                        'is_standard_menu' => $delivery->is_standard_menu,
                        'dietary_tags' => $delivery->dietary_tags_snapshot ?? [],
                        'dietary_notes' => $delivery->dietary_notes_snapshot,
                    ];
                }
            }
        }

        return [
            'is_printable' => true,
            'batch_status' => $batch->status->value,
            'dispatch_date' => $dateString,
            'default_format' => $kitchen->default_label_format->value,
            'kitchen_name' => $kitchen->name,
            'zones' => $batch->zones->map(static function ($z): array {
                $courier = $z->courier;

                return [
                    'id' => $z->id,
                    'zone_code' => $z->zone_code,
                    'courier_name' => $courier !== null
                        ? ($courier->courier_code ?: $courier->name)
                        : 'Belum ditugaskan',
                    'total_stops' => $z->total_stops,
                    'total_boxes' => $z->total_boxes,
                ];
            })->values()->all(),
            'labels' => $labels,
        ];
    }
}
