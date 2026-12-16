<?php

namespace App\Http\Resources;

use App\Models\Delivery;
use App\Services\Reusable\GoogleMapsUrlService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Delivery
 */
class DeliveryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var GoogleMapsUrlService $mapsUrl */
        $mapsUrl = app(GoogleMapsUrlService::class);

        return [
            'id' => $this->id,
            'dispatch_batch_id' => $this->dispatch_batch_id,
            'dispatch_zone_id' => $this->dispatch_zone_id,
            'customer_id' => $this->customer_id,
            'source_type' => $this->source_type->value,
            'delivery_date' => $this->delivery_date->toDateString(),
            'sequence_number' => $this->sequence_number,
            'polar_angle_deg' => $this->polar_angle_deg !== null ? (float) $this->polar_angle_deg : null,
            'distance_from_prev_km' => $this->distance_from_prev_km !== null ? (float) $this->distance_from_prev_km : null,
            'menu_name_snapshot' => $this->menu_name_snapshot,
            'portions' => $this->portions,
            'is_standard_menu' => $this->is_standard_menu,
            'dietary_tags_snapshot' => $this->dietary_tags_snapshot ?? [],
            'dietary_notes_snapshot' => $this->dietary_notes_snapshot,
            'customer_name_snapshot' => $this->customer_name_snapshot,
            'customer_phone_snapshot' => $this->customer_phone_snapshot,
            'whatsapp_url' => "https://wa.me/{$this->customer_phone_snapshot}",
            'address_snapshot' => $this->address_snapshot,
            'short_address_snapshot' => $this->short_address_snapshot,
            'landmark_snapshot' => $this->landmark_snapshot,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'navigation_url' => $mapsUrl->buildSingleDestinationUrl((float) $this->latitude, (float) $this->longitude),
            'is_vip' => $this->relationLoaded('customer') && $this->customer !== null && $this->customer->is_vip,
            'status' => $this->status->value,
            'delivered_at' => $this->delivered_at?->toISOString(),
            'delivery_notes' => $this->delivery_notes,
        ];
    }
}
