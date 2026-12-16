<?php

namespace Database\Factories;

use App\Models\Kitchen;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TimeSlot>
 */
class TimeSlotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = 'SLOT-'.Str::upper(Str::random(4));

        return [
            'kitchen_id' => Kitchen::factory(),
            'code' => $code,
            'name' => 'Kloter '.$code,
            'start_time' => '10:30:00',
            'end_time' => '12:30:00',
            'sort_order' => 1,
            'is_active' => true,
        ];
    }
}
