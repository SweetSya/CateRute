<?php

namespace App\Http\Requests\Dispatch;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateDispatchRequest extends FormRequest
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

        return [
            'date' => ['required', 'date'],
            'time_slot_id' => [
                'required',
                'integer',
                Rule::exists('time_slots', 'id')->where('kitchen_id', $user->kitchen_id),
            ],
            'max_boxes_per_zone' => ['nullable', 'integer', 'min:1', 'max:200'],
            'max_stops_per_zone' => ['nullable', 'integer', 'min:1', 'max:200'],
            'max_cluster_radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:100'],
        ];
    }
}
