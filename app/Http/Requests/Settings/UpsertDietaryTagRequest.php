<?php

namespace App\Http\Requests\Settings;

use App\Models\DietaryTag;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertDietaryTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name') && is_string($this->input('name'))) {
            $this->merge([
                'name' => trim($this->input('name')),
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
        $routeTag = $this->route('dietaryTag');
        $ignoreId = $routeTag instanceof DietaryTag ? $routeTag->id : null;

        $uniqueName = Rule::unique('dietary_tags', 'name')
            ->where('kitchen_id', $user->kitchen_id);

        if ($ignoreId !== null) {
            $uniqueName->ignore($ignoreId);
        }

        return [
            'name' => ['required', 'string', 'max:60', $uniqueName],
            'color' => ['required', 'string', Rule::in(['red', 'amber', 'emerald', 'blue', 'purple', 'zinc'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
