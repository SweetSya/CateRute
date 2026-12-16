<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kitchen_id' => $this->kitchen_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'courier_code' => $this->courier_code,
            'max_boxes_override' => $this->max_boxes_override,
            'max_stops_override' => $this->max_stops_override,
            'is_active' => $this->is_active,
        ];
    }
}
