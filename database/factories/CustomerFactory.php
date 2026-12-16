<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Kitchen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $address = fake()->streetAddress().', Jakarta';

        return [
            'kitchen_id' => Kitchen::factory(),
            'name' => fake()->name(),
            'phone' => '62812'.fake()->numerify('########'),
            'address' => $address,
            'short_address' => mb_substr($address, 0, 80),
            'landmark' => 'Dekat '.fake()->streetName(),
            'latitude' => fake()->latitude(-6.30, -6.12),
            'longitude' => fake()->longitude(106.75, 106.92),
            'raw_maps_url' => null,
            'dietary_notes' => null,
            'is_vip' => false,
            'is_active' => true,
        ];
    }
}
