<?php

namespace Database\Factories;

use App\Enums\DailyOrderStatus;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyOrder>
 */
class DailyOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kitchen_id' => Kitchen::factory(),
            'customer_id' => Customer::factory(),
            'time_slot_id' => TimeSlot::factory(),
            'order_date' => now()->toDateString(),
            'order_number' => null,
            'menu_name' => 'Paket Harian Standar',
            'portions' => 1,
            'dietary_notes' => null,
            'address_override' => null,
            'short_address_override' => null,
            'landmark_override' => null,
            'latitude_override' => null,
            'longitude_override' => null,
            'total_price' => 35000,
            'status' => DailyOrderStatus::Confirmed,
            'notes' => null,
            'created_by' => null,
        ];
    }
}
