<?php

namespace App\Http\Resources;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Subscription
 */
class SubscriptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'subscription_plan_id' => $this->subscription_plan_id,
            'plan' => new SubscriptionPlanResource($this->whenLoaded('plan')),
            'total_days' => $this->total_days,
            'operating_days' => $this->operating_days,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'status' => $this->status->value,
            'notes' => $this->notes,
            'time_slots' => SubscriptionTimeSlotResource::collection($this->whenLoaded('timeSlots')),
            'skips' => SubscriptionSkipResource::collection($this->whenLoaded('skips')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
