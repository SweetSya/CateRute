<?php

namespace App\Http\Requests\KitchenSheet;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KitchenSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(
            UserRole::Owner,
            UserRole::Admin,
            UserRole::KitchenStaff,
        ) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'date' => ['sometimes', 'date'],
            'time_slot_id' => [
                'nullable',
                'integer',
                Rule::exists('time_slots', 'id')->where('kitchen_id', $user->kitchen_id),
            ],
        ];
    }
}
