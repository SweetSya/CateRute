<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Customer;
use App\Models\Kitchen;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = now()->startOfDay();

        return [
            'kitchen_id' => Kitchen::factory(),
            'customer_id' => Customer::factory(),
            'subscription_plan_id' => null,
            'total_days' => 10,
            'operating_days' => [1, 2, 3, 4, 5],
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays(14)->toDateString(),
            'status' => SubscriptionStatus::Active,
            'notes' => null,
        ];
    }
}
