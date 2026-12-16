<?php

namespace App\Http\Requests\Settings;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertTeamMemberRequest extends FormRequest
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
        /** @var User $actor */
        $actor = $this->user();
        $routeMember = $this->route('teamMember');
        $isUpdate = $routeMember instanceof User;
        $ignoreId = $isUpdate ? $routeMember->id : null;

        $emailUnique = Rule::unique('users', 'email');
        $courierCodeUnique = Rule::unique('users', 'courier_code')
            ->where('kitchen_id', $actor->kitchen_id);

        if ($ignoreId !== null) {
            $emailUnique->ignore($ignoreId);
            $courierCodeUnique->ignore($ignoreId);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $emailUnique],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:6', 'max:100'],
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
            'courier_code' => [
                Rule::requiredIf($this->input('role') === UserRole::Courier->value),
                'nullable',
                'string',
                'max:20',
                $courierCodeUnique,
            ],
            'max_boxes_override' => ['nullable', 'integer', 'min:1', 'max:200'],
            'max_stops_override' => ['nullable', 'integer', 'min:1', 'max:200'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
