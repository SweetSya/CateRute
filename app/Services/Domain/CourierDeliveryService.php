<?php

namespace App\Services\Domain;

use App\Enums\DeliveryStatus;
use App\Enums\DispatchBatchStatus;
use App\Enums\DispatchZoneStatus;
use App\Models\Delivery;
use App\Models\DispatchBatch;
use App\Models\DispatchZone;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourierDeliveryService
{
    /**
     * Fetch active assigned zones for a courier on the given date (only locked / in_progress / completed batches).
     *
     * @return Collection<int, DispatchZone>
     */
    public function getAssignments(User $courier, CarbonInterface $date): Collection
    {
        $dateString = Carbon::instance($date)->toDateString();

        return DispatchZone::query()
            ->with([
                'batch.timeSlot',
                'courier',
                'deliveries' => function ($query): void {
                    $query->where('status', '!=', DeliveryStatus::Cancelled->value)
                        ->orderBy('sequence_number')
                        ->orderBy('id');
                },
            ])
            ->where('courier_id', $courier->id)
            ->whereHas('batch', function ($batchQuery) use ($dateString): void {
                $batchQuery->whereDate('dispatch_date', $dateString)
                    ->whereIn('status', [
                        DispatchBatchStatus::Locked->value,
                        DispatchBatchStatus::InProgress->value,
                        DispatchBatchStatus::Completed->value,
                    ]);
            })
            ->orderBy('dispatch_batch_id')
            ->orderBy('zone_number')
            ->get();
    }

    /**
     * Mark a delivery stop as delivered and cascade progress updates to its zone and batch.
     *
     * @throws ValidationException
     */
    public function markDelivered(Delivery $delivery, User $courier, ?string $notes = null): Delivery
    {
        /** @var DispatchBatch $batch */
        $batch = $delivery->batch()->firstOrFail();

        if (! in_array($batch->status, [DispatchBatchStatus::Locked, DispatchBatchStatus::InProgress], true)) {
            throw ValidationException::withMessages([
                'delivery' => 'Rute kloter ini belum dikunci atau sudah selesai.',
            ]);
        }

        if ($delivery->status === DeliveryStatus::Delivered) {
            return $delivery;
        }

        return DB::transaction(function () use ($delivery, $batch, $courier, $notes): Delivery {
            $delivery->update([
                'status' => DeliveryStatus::Delivered,
                'delivered_at' => now(),
                'delivered_by' => $courier->id,
                'delivery_notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $delivery->delivery_notes,
            ]);

            if ($delivery->dispatch_zone_id !== null) {
                /** @var DispatchZone $zone */
                $zone = DispatchZone::query()->findOrFail($delivery->dispatch_zone_id);

                $totalActive = $zone->deliveries()
                    ->where('status', '!=', DeliveryStatus::Cancelled->value)
                    ->count();
                $deliveredCount = $zone->deliveries()
                    ->where('status', DeliveryStatus::Delivered->value)
                    ->count();

                $zoneCompleted = $totalActive > 0 && $deliveredCount >= $totalActive;

                $zone->update([
                    'delivered_stops' => $deliveredCount,
                    'started_at' => $zone->started_at ?? now(),
                    'status' => $zoneCompleted ? DispatchZoneStatus::Completed : DispatchZoneStatus::InProgress,
                    'completed_at' => $zoneCompleted ? now() : null,
                ]);
            }

            $allZonesCompleted = ! DispatchZone::query()
                ->where('dispatch_batch_id', $batch->id)
                ->where('total_stops', '>', 0)
                ->where('status', '!=', DispatchZoneStatus::Completed->value)
                ->exists();

            $batch->update([
                'status' => $allZonesCompleted ? DispatchBatchStatus::Completed : DispatchBatchStatus::InProgress,
            ]);

            return $delivery->refresh();
        });
    }
}
