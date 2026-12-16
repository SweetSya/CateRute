<?php

namespace App\Http\Requests\Subscription;

use App\Enums\SubscriptionStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertSubscriptionRequest extends FormRequest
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
        $kitchenId = $user->kitchen_id;

        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('kitchen_id', $kitchenId)->whereNull('deleted_at'),
            ],
            'subscription_plan_id' => [
                'nullable',
                'integer',
                Rule::exists('subscription_plans', 'id')->where('kitchen_id', $kitchenId),
            ],
            'total_days' => ['required', 'integer', 'min:1', 'max:365'],
            'operating_days' => ['required', 'array', 'min:1'],
            'operating_days.*' => ['integer', 'between:1,7'],
            'start_date' => ['required', 'date'],
            'status' => ['sometimes', 'string', Rule::enum(SubscriptionStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'time_slots' => ['required', 'array', 'min:1'],
            'time_slots.*.time_slot_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('time_slots', 'id')->where('kitchen_id', $kitchenId),
            ],
            'time_slots.*.portions' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
