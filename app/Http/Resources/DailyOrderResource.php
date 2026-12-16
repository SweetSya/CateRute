<?php

namespace App\Http\Resources;

use App\Models\DailyOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DailyOrder
 */
class DailyOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasAddressOverride = $this->address_override !== null
            || $this->latitude_override !== null
            || $this->longitude_override !== null;

        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'time_slot_id' => $this->time_slot_id,
            'time_slot' => new TimeSlotResource($this->whenLoaded('timeSlot')),
            'order_date' => $this->order_date->toDateString(),
            'order_number' => $this->order_number,
            'menu_name' => $this->menu_name,
            'portions' => $this->portions,
            'dietary_notes' => $this->dietary_notes,
            'dietary_tags' => DietaryTagResource::collection($this->whenLoaded('dietaryTags')),
            'dietary_tag_ids' => $this->whenLoaded(
                'dietaryTags',
                fn (): array => $this->dietaryTags->pluck('id')->all(),
            ),
            'address_override' => $this->address_override,
            'short_address_override' => $this->short_address_override,
            'landmark_override' => $this->landmark_override,
            'latitude_override' => $this->latitude_override !== null ? (float) $this->latitude_override : null,
            'longitude_override' => $this->longitude_override !== null ? (float) $this->longitude_override : null,
            'has_address_override' => $hasAddressOverride,
            'total_price' => $this->total_price,
            'status' => $this->status->value,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
