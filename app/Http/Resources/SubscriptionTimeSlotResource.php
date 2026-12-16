<?php

namespace App\Http\Resources;

use App\Models\SubscriptionTimeSlot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SubscriptionTimeSlot
 */
class SubscriptionTimeSlotResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subscription_id' => $this->subscription_id,
            'time_slot_id' => $this->time_slot_id,
            'time_slot' => new TimeSlotResource($this->whenLoaded('timeSlot')),
            'portions' => $this->portions,
            'total_days' => $this->total_days,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'is_active' => $this->is_active,
        ];
    }
}
