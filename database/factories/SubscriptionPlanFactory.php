<?php

namespace Database\Factories;

use App\Models\Kitchen;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kitchen_id' => Kitchen::factory(),
            'name' => 'Paket '.fake()->randomElement([5, 10, 20]).' Hari',
            'total_days' => 10,
            'default_operating_days' => [1, 2, 3, 4, 5],
            'default_portions' => 1,
            'price' => 350000,
            'is_active' => true,
        ];
    }
}
