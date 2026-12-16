<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpsertSubscriptionPlanRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:100'],
            'total_days' => ['required', 'integer', 'min:1', 'max:365'],
            'default_operating_days' => ['required', 'array', 'min:1'],
            'default_operating_days.*' => ['integer', 'between:1,7'],
            'default_portions' => ['required', 'integer', 'min:1', 'max:100'],
            'price' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
