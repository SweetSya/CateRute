<?php

namespace Database\Factories;

use App\Models\Kitchen;
use App\Models\Subscription;
use App\Models\SubscriptionTimeSlot;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionTimeSlot>
 */
class SubscriptionTimeSlotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = now()->startOfDay();

        return [
            'kitchen_id' => Kitchen::factory(),
            'subscription_id' => Subscription::factory(),
            'time_slot_id' => TimeSlot::factory(),
            'portions' => 1,
            'total_days' => 10,
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays(14)->toDateString(),
            'is_active' => true,
        ];
    }
}
