<?php

namespace App\Http\Resources;

use App\Models\SubscriptionSkip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SubscriptionSkip
 */
class SubscriptionSkipResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subscription_id' => $this->subscription_id,
            'subscription_time_slot_id' => $this->subscription_time_slot_id,
            'subscription_time_slot' => new SubscriptionTimeSlotResource($this->whenLoaded('subscriptionTimeSlot')),
            'skip_date' => $this->skip_date->toDateString(),
            'reason' => $this->reason,
        ];
    }
}
