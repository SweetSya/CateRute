<?php

namespace App\Http\Requests\Dispatch;

use App\Models\DispatchZone;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReorderZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $zone = $this->route('dispatchZone');
        $zoneId = $zone instanceof DispatchZone ? $zone->id : 0;

        return [
            'delivery_ids' => ['required', 'array', 'min:1'],
            'delivery_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('deliveries', 'id')
                    ->where('kitchen_id', $user->kitchen_id)
                    ->where('dispatch_zone_id', $zoneId),
            ],
        ];
    }
}
