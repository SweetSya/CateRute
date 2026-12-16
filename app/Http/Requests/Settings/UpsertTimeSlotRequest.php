<?php

namespace App\Http\Requests\Settings;

use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertTimeSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code') && is_string($this->input('code'))) {
            $this->merge([
                'code' => strtoupper(trim($this->input('code'))),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $routeSlot = $this->route('timeSlot');
        $ignoreId = $routeSlot instanceof TimeSlot ? $routeSlot->id : null;

        $uniqueCode = Rule::unique('time_slots', 'code')
            ->where('kitchen_id', $user->kitchen_id);

        if ($ignoreId !== null) {
            $uniqueCode->ignore($ignoreId);
        }

        return [
            'code' => ['required', 'string', 'max:20', 'alpha_dash', $uniqueCode],
            'name' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
