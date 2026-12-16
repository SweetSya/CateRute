<?php

use App\Enums\DailyOrderStatus;
use App\Models\Customer;
use App\Models\DietaryTag;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('owner can CRUD daily orders with custom dietary tags, menu name, and address override', function (): void {
    $kitchen = Kitchen::factory()->dailyOrderOnly()->create();
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);
    $customer = Customer::factory()->create(['kitchen_id' => $kitchen->id]);
    $slot = TimeSlot::factory()->create(['kitchen_id' => $kitchen->id, 'code' => 'SIANG']);
    $tag = DietaryTag::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Tanpa Pedas']);

    $this->actingAs($owner)->get(route('daily-orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('DailyOrders/index'));

    $created = $this->actingAs($owner)->postJson('/api/v1/daily-orders', [
        'customer_id' => $customer->id,
        'time_slot_id' => $slot->id,
        'order_date' => '2026-12-20',
        'menu_name' => 'Paket Ayam Bakar',
        'portions' => 3,
        'dietary_tag_ids' => [$tag->id],
        'dietary_notes' => 'Sambal dipisah',
        'address_override' => 'Gedung Menara Sudirman Lt. 12',
        'landmark_override' => 'Titip resepsionis lobi utara',
        'latitude_override' => -6.2245000,
        'longitude_override' => 106.8090000,
        'total_price' => 120000,
        'status' => DailyOrderStatus::Confirmed->value,
    ]);

    $created->assertCreated()
        ->assertJsonPath('data.menu_name', 'Paket Ayam Bakar')
        ->assertJsonPath('data.portions', 3)
        ->assertJsonPath('data.has_address_override', true)
        ->assertJsonPath('data.total_price', 120000)
        ->assertJsonCount(1, 'data.dietary_tags');

    expect($created->json('data.order_number'))->toStartWith('ORD-20261220-');

    $orderId = $created->json('data.id');

    // Filter by date & slot
    $this->actingAs($owner)
        ->getJson("/api/v1/daily-orders?order_date=2026-12-20&time_slot_id={$slot->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Update status to cancelled
    $this->actingAs($owner)->putJson("/api/v1/daily-orders/{$orderId}", [
        'customer_id' => $customer->id,
        'time_slot_id' => $slot->id,
        'order_date' => '2026-12-20',
        'menu_name' => 'Paket Ayam Bakar',
        'portions' => 2,
        'total_price' => 80000,
        'status' => DailyOrderStatus::Cancelled->value,
    ])->assertOk()
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.portions', 2);

    $this->actingAs($owner)->deleteJson("/api/v1/daily-orders/{$orderId}")->assertOk();
});

test('daily orders enforce strict multi-tenant isolation across kitchens', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);
    $ownerB = User::factory()->owner()->create(['kitchen_id' => $kitchenB->id]);

    $customerA = Customer::factory()->create(['kitchen_id' => $kitchenA->id]);
    $slotA = TimeSlot::factory()->create(['kitchen_id' => $kitchenA->id]);
    $tagB = DietaryTag::factory()->create(['kitchen_id' => $kitchenB->id]);

    // Kitchen A cannot attach Kitchen B's dietary tag
    $this->actingAs($ownerA)->postJson('/api/v1/daily-orders', [
        'customer_id' => $customerA->id,
        'time_slot_id' => $slotA->id,
        'order_date' => '2026-12-20',
        'portions' => 1,
        'dietary_tag_ids' => [$tagB->id],
    ])->assertUnprocessable()->assertJsonValidationErrors('dietary_tag_ids.0');

    // Create valid order in Kitchen A
    $orderAId = $this->actingAs($ownerA)->postJson('/api/v1/daily-orders', [
        'customer_id' => $customerA->id,
        'time_slot_id' => $slotA->id,
        'order_date' => '2026-12-20',
        'portions' => 1,
    ])->assertCreated()->json('data.id');

    // Kitchen B cannot view or delete Kitchen A's order
    $this->actingAs($ownerB)->getJson("/api/v1/daily-orders/{$orderAId}")->assertNotFound();
    $this->actingAs($ownerB)->deleteJson("/api/v1/daily-orders/{$orderAId}")->assertNotFound();
});
