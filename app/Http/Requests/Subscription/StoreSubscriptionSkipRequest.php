<?php

namespace App\Http\Requests\Subscription;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionSkipRequest extends FormRequest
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
        $routeSubscription = $this->route('subscription');
        $subscriptionId = $routeSubscription instanceof Subscription ? $routeSubscription->id : 0;

        return [
            'skip_date' => ['required', 'date'],
            'subscription_time_slot_id' => [
                'nullable',
                'integer',
                Rule::exists('subscription_time_slots', 'id')
                    ->where('kitchen_id', $user->kitchen_id)
                    ->where('subscription_id', $subscriptionId),
            ],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
