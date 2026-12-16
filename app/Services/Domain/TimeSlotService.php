<?php

namespace App\Services\Domain;

use App\Models\DailyOrder;
use App\Models\DispatchBatch;
use App\Models\SubscriptionTimeSlot;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TimeSlotService
{
    /**
     * @return Collection<int, TimeSlot>
     */
    public function list(): Collection
    {
        return TimeSlot::query()
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): TimeSlot
    {
        $data['code'] = strtoupper(trim((string) $data['code']));

        return TimeSlot::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(TimeSlot $timeSlot, array $data): TimeSlot
    {
        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim((string) $data['code']));
        }

        $timeSlot->update($data);

        return $timeSlot->refresh();
    }

    /**
     * @throws ValidationException
     */
    public function delete(TimeSlot $timeSlot): void
    {
        $isInUse = SubscriptionTimeSlot::query()->where('time_slot_id', $timeSlot->id)->exists()
            || DailyOrder::query()->where('time_slot_id', $timeSlot->id)->exists()
            || DispatchBatch::query()->where('time_slot_id', $timeSlot->id)->exists();

        if ($isInUse) {
            throw ValidationException::withMessages([
                'time_slot' => 'Time slot tidak dapat dihapus karena sudah dipakai pada langganan, order, atau dispatch. Nonaktifkan saja.',
            ]);
        }

        $timeSlot->delete();
    }
}
