<?php

namespace Database\Factories;

use App\Enums\DeliverySourceType;
use App\Enums\DeliveryStatus;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DispatchBatch;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Delivery>
 */
class DeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $address = fake()->streetAddress().', Jakarta';

        return [
            'kitchen_id' => Kitchen::factory(),
            'dispatch_batch_id' => DispatchBatch::factory(),
            'dispatch_zone_id' => null,
            'customer_id' => Customer::factory(),
            'source_type' => DeliverySourceType::DailyOrder,
            'subscription_id' => null,
            'subscription_time_slot_id' => null,
            'daily_order_id' => null,
            'time_slot_id' => TimeSlot::factory(),
            'delivery_date' => now()->toDateString(),
            'sequence_number' => null,
            'polar_angle_deg' => null,
            'distance_from_prev_km' => null,
            'menu_name_snapshot' => null,
            'portions' => 1,
            'is_standard_menu' => true,
            'dietary_tags_snapshot' => null,
            'dietary_notes_snapshot' => null,
            'customer_name_snapshot' => fake()->name(),
            'customer_phone_snapshot' => '62812'.fake()->numerify('########'),
            'address_snapshot' => $address,
            'short_address_snapshot' => mb_substr($address, 0, 80),
            'landmark_snapshot' => 'Pagar hitam',
            'latitude' => fake()->latitude(-6.30, -6.12),
            'longitude' => fake()->longitude(106.75, 106.92),
            'status' => DeliveryStatus::Scheduled,
            'delivered_at' => null,
            'delivered_by' => null,
            'delivery_notes' => null,
            'proof_photo_path' => null,
        ];
    }
}
