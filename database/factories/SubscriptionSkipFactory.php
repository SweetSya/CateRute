<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Kitchen;
use App\Models\Subscription;
use App\Models\SubscriptionSkip;
use App\Models\SubscriptionTimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionSkip>
 */
class SubscriptionSkipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kitchen_id' => Kitchen::factory(),
            'subscription_id' => Subscription::factory(),
            'subscription_time_slot_id' => SubscriptionTimeSlot::factory(),
            'customer_id' => Customer::factory(),
            'skip_date' => now()->addDay()->toDateString(),
            'reason' => 'Ke luar kota',
            'created_by' => null,
        ];
    }
}
