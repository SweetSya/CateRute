<?php

namespace App\Http\Resources;

use App\Models\Kitchen;
use App\Services\Reusable\FileManagerService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Kitchen
 */
class KitchenResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FileManagerService $fileManager */
        $fileManager = app(FileManagerService::class);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'order_mode' => $this->order_mode->value,
            'order_mode_label' => $this->order_mode->label(),
            'supports_subscriptions' => $this->order_mode->supportsSubscriptions(),
            'supports_daily_orders' => $this->order_mode->supportsDailyOrders(),
            'phone' => $this->phone,
            'address' => $this->address,
            'logo_path' => $this->logo_path,
            'logo_url' => $fileManager->getPublicUrl($this->logo_path, $this->id),
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'timezone' => $this->timezone,
            'cutoff_time' => substr($this->cutoff_time, 0, 5),
            'default_max_boxes_per_zone' => $this->default_max_boxes_per_zone,
            'default_max_stops_per_zone' => $this->default_max_stops_per_zone,
            'default_max_cluster_radius_km' => (float) $this->default_max_cluster_radius_km,
            'default_label_format' => $this->default_label_format->value,
            'default_label_format_label' => $this->default_label_format->label(),
            'is_active' => $this->is_active,
        ];
    }
}
