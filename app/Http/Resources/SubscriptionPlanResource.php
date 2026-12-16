<?php

namespace App\Http\Resources;

use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SubscriptionPlan
 */
class SubscriptionPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'total_days' => $this->total_days,
            'default_operating_days' => $this->default_operating_days,
            'default_portions' => $this->default_portions,
            'price' => $this->price,
            'is_active' => $this->is_active,
        ];
    }
}
