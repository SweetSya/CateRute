<?php

namespace Database\Factories;

use App\Enums\DispatchZoneStatus;
use App\Models\DispatchBatch;
use App\Models\DispatchZone;
use App\Models\Kitchen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DispatchZone>
 */
class DispatchZoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kitchen_id' => Kitchen::factory(),
            'dispatch_batch_id' => DispatchBatch::factory(),
            'courier_id' => null,
            'zone_number' => 1,
            'zone_code' => 'Z1',
            'total_stops' => 0,
            'total_boxes' => 0,
            'delivered_stops' => 0,
            'estimated_distance_km' => null,
            'is_manually_adjusted' => false,
            'status' => DispatchZoneStatus::Pending,
            'started_at' => null,
            'completed_at' => null,
        ];
    }
}
