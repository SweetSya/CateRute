<?php

namespace Database\Seeders;

use App\Enums\KitchenOrderMode;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\DietaryTag;
use App\Models\Kitchen;
use App\Models\SubscriptionPlan;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Reusable\TenantContextService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with two isolated demo kitchens.
     */
    public function run(): void
    {
        $kitchenA = Kitchen::query()->create([
            'name' => 'Dapur Sehat Bu Sari',
            'slug' => 'dapur-sehat-bu-sari',
            'order_mode' => KitchenOrderMode::Hybrid,
            'phone' => '6281200001111',
            'address' => 'Jl. Sudirman No. 10, Jakarta Pusat',
            'latitude' => -6.2087634,
            'longitude' => 106.8455990,
        ]);

        TenantContextService::runForKitchen($kitchenA, function () use ($kitchenA): void {
            User::factory()->owner()->create([
                'kitchen_id' => $kitchenA->id,
                'name' => 'Sari Pemilik',
                'email' => 'owner@dapursari.test',
            ]);

            User::factory()->kitchenStaff()->create([
                'kitchen_id' => $kitchenA->id,
                'name' => 'Rina Dapur',
                'email' => 'dapur@dapursari.test',
            ]);

            User::factory()->courier('K-Budi')->create([
                'kitchen_id' => $kitchenA->id,
                'name' => 'Budi Santoso',
                'email' => 'budi@dapursari.test',
            ]);

            TimeSlot::query()->create([
                'code' => 'PAGI',
                'name' => 'Kloter Pagi',
                'start_time' => '06:30:00',
                'end_time' => '08:30:00',
                'sort_order' => 1,
            ]);

            TimeSlot::query()->create([
                'code' => 'SIANG',
                'name' => 'Kloter Siang',
                'start_time' => '10:30:00',
                'end_time' => '12:30:00',
                'sort_order' => 2,
            ]);

            TimeSlot::query()->create([
                'code' => 'SORE',
                'name' => 'Kloter Sore',
                'start_time' => '16:00:00',
                'end_time' => '18:00:00',
                'sort_order' => 3,
            ]);

            $noSpicy = DietaryTag::query()->create(['name' => 'Tanpa Pedas', 'color' => 'amber']);
            DietaryTag::query()->create(['name' => 'No Seafood', 'color' => 'red']);
            DietaryTag::query()->create(['name' => 'Tanpa Udang', 'color' => 'red']);

            SubscriptionPlan::query()->create([
                'name' => 'Paket Karyawan 10 Hari',
                'total_days' => 10,
                'default_operating_days' => [1, 2, 3, 4, 5],
                'default_portions' => 1,
                'price' => 350000,
            ]);

            $customer = Customer::factory()->create([
                'kitchen_id' => $kitchenA->id,
                'name' => 'Andi Pratama',
            ]);
            $customer->dietaryTags()->attach($noSpicy->id, ['kitchen_id' => $kitchenA->id]);
        });

        $kitchenB = Kitchen::query()->create([
            'name' => 'Katering PO Nusantara',
            'slug' => 'katering-po-nusantara',
            'order_mode' => KitchenOrderMode::DailyOrder,
            'phone' => '6281200002222',
            'address' => 'Jl. Braga No. 25, Bandung',
            'latitude' => -6.9174639,
            'longitude' => 107.6191228,
        ]);

        TenantContextService::runForKitchen($kitchenB, function () use ($kitchenB): void {
            User::factory()->create([
                'kitchen_id' => $kitchenB->id,
                'name' => 'Admin Nusantara',
                'email' => 'admin@nusantara.test',
                'role' => UserRole::Owner,
            ]);

            TimeSlot::query()->create([
                'code' => 'SIANG',
                'name' => 'Kloter Siang',
                'start_time' => '11:00:00',
                'end_time' => '13:00:00',
                'sort_order' => 1,
            ]);
        });
    }
}
