<?php

namespace App\Http\Resources;

use App\Models\Delivery;
use App\Models\DispatchBatch;
use App\Models\DispatchZone;
use App\Services\Reusable\GoogleMapsUrlService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DispatchZone
 */
class DispatchZoneResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $previewUrls = [];

        if ($this->relationLoaded('deliveries') && $this->deliveries->isNotEmpty()) {
            /** @var GoogleMapsUrlService $mapsUrl */
            $mapsUrl = app(GoogleMapsUrlService::class);
            $batch = $this->relationLoaded('batch') ? $this->batch : $this->batch()->first();

            if ($batch instanceof DispatchBatch) {
                $stops = $this->deliveries
                    ->sortBy('sequence_number')
                    ->values()
                    ->map(static fn (Delivery $d, int $index): array => [
                        'sequence' => $d->sequence_number ?? ($index + 1),
                        'latitude' => (float) $d->latitude,
                        'longitude' => (float) $d->longitude,
                    ])
                    ->all();

                $previewUrls = $mapsUrl->buildMultiStopPreviewUrls(
                    (float) $batch->hub_latitude,
                    (float) $batch->hub_longitude,
                    $stops,
                );
            }
        }

        return [
            'id' => $this->id,
            'dispatch_batch_id' => $this->dispatch_batch_id,
            'courier_id' => $this->courier_id,
            'courier' => new UserResource($this->whenLoaded('courier')),
            'zone_number' => $this->zone_number,
            'zone_code' => $this->zone_code,
            'total_stops' => $this->total_stops,
            'total_boxes' => $this->total_boxes,
            'delivered_stops' => $this->delivered_stops,
            'estimated_distance_km' => $this->estimated_distance_km !== null ? (float) $this->estimated_distance_km : null,
            'is_manually_adjusted' => $this->is_manually_adjusted,
            'status' => $this->status->value,
            'preview_maps_urls' => $previewUrls,
            'deliveries' => DeliveryResource::collection($this->whenLoaded('deliveries')),
            'started_at' => $this->started_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
        ];
    }
}
