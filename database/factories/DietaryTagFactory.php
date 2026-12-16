<?php

namespace Database\Factories;

use App\Models\DietaryTag;
use App\Models\Kitchen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DietaryTag>
 */
class DietaryTagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kitchen_id' => Kitchen::factory(),
            'name' => fake()->unique()->words(2, true),
            'color' => 'red',
            'is_active' => true,
        ];
    }
}
