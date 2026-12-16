<?php

namespace Database\Factories;

use App\Enums\KitchenOrderMode;
use App\Enums\LabelFormat;
use App\Models\Kitchen;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Kitchen>
 */
class KitchenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Dapur '.fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'order_mode' => KitchenOrderMode::Hybrid,
            'phone' => '62812'.fake()->numerify('########'),
            'address' => fake()->address(),
            'latitude' => -6.2000000,
            'longitude' => 106.8166667,
            'timezone' => 'Asia/Jakarta',
            'cutoff_time' => '20:00:00',
            'default_max_boxes_per_zone' => 20,
            'default_max_stops_per_zone' => 15,
            'default_max_cluster_radius_km' => 5.00,
            'default_label_format' => LabelFormat::Thermal58,
            'is_active' => true,
        ];
    }

    public function subscriptionOnly(): static
    {
        return $this->state(fn (): array => [
            'order_mode' => KitchenOrderMode::Subscription,
        ]);
    }

    public function dailyOrderOnly(): static
    {
        return $this->state(fn (): array => [
            'order_mode' => KitchenOrderMode::DailyOrder,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
