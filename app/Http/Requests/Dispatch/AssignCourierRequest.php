<?php

namespace App\Http\Requests\Dispatch;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignCourierRequest extends FormRequest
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
            'courier_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('kitchen_id', $user->kitchen_id)
                    ->where('is_active', true),
            ],
        ];
    }
}
