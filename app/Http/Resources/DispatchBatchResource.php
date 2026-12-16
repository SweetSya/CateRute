<?php

namespace App\Http\Resources;

use App\Models\DispatchBatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DispatchBatch
 */
class DispatchBatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'time_slot_id' => $this->time_slot_id,
            'time_slot' => new TimeSlotResource($this->whenLoaded('timeSlot')),
            'dispatch_date' => $this->dispatch_date->toDateString(),
            'status' => $this->status->value,
            'hub_latitude' => (float) $this->hub_latitude,
            'hub_longitude' => (float) $this->hub_longitude,
            'max_boxes_per_zone' => $this->max_boxes_per_zone,
            'max_stops_per_zone' => $this->max_stops_per_zone,
            'max_cluster_radius_km' => (float) $this->max_cluster_radius_km,
            'total_zones' => $this->total_zones,
            'total_stops' => $this->total_stops,
            'total_boxes' => $this->total_boxes,
            'generated_at' => $this->generated_at?->toISOString(),
            'locked_at' => $this->locked_at?->toISOString(),
            'locked_by_name' => $this->whenLoaded('lockedByUser', fn (): ?string => $this->lockedByUser?->name),
            'zones' => DispatchZoneResource::collection($this->whenLoaded('zones')),
            'unassigned_deliveries' => DeliveryResource::collection($this->whenLoaded('deliveries')),
        ];
    }
}
