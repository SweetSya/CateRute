<?php

namespace Database\Factories;

use App\Enums\DispatchBatchStatus;
use App\Models\DispatchBatch;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DispatchBatch>
 */
class DispatchBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kitchen_id' => Kitchen::factory(),
            'time_slot_id' => TimeSlot::factory(),
            'dispatch_date' => now()->toDateString(),
            'status' => DispatchBatchStatus::Draft,
            'hub_latitude' => -6.2000000,
            'hub_longitude' => 106.8166667,
            'max_boxes_per_zone' => 20,
            'max_stops_per_zone' => 15,
            'max_cluster_radius_km' => 5.00,
            'total_zones' => 0,
            'total_stops' => 0,
            'total_boxes' => 0,
            'generated_at' => null,
            'locked_at' => null,
            'locked_by' => null,
        ];
    }
}
