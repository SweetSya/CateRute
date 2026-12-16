<?php

namespace App\Http\Resources;

use App\Models\Customer;
use App\Services\Reusable\GoogleMapsUrlService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class CustomerResource extends JsonResource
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
            'name' => $this->name,
            'phone' => $this->phone,
            'whatsapp_url' => "https://wa.me/{$this->phone}",
            'address' => $this->address,
            'short_address' => $this->short_address,
            'landmark' => $this->landmark,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'maps_url' => $mapsUrl->buildSingleDestinationUrl((float) $this->latitude, (float) $this->longitude),
            'raw_maps_url' => $this->raw_maps_url,
            'dietary_notes' => $this->dietary_notes,
            'dietary_tags' => DietaryTagResource::collection($this->whenLoaded('dietaryTags')),
            'dietary_tag_ids' => $this->whenLoaded(
                'dietaryTags',
                fn (): array => $this->dietaryTags->pluck('id')->all(),
            ),
            'is_vip' => $this->is_vip,
            'is_active' => $this->is_active,
            'subscriptions_count' => $this->whenCounted('subscriptions'),
            'daily_orders_count' => $this->whenCounted('dailyOrders'),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
