<?php

use App\Enums\DailyOrderStatus;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\DietaryTag;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('labels require locked batch, format route-synced codes properly, and support reverse packing and per-box copies', function (): void {
    $kitchen = Kitchen::factory()->dailyOrderOnly()->create(['name' => 'Dapur Sari']);
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);
    $staff = User::factory()->kitchenStaff()->create(['kitchen_id' => $kitchen->id]);
    $courier = User::factory()->courier('K-Budi')->create(['kitchen_id' => $kitchen->id]);
    $slot = TimeSlot::factory()->create(['kitchen_id' => $kitchen->id, 'code' => 'SIANG']);
    $tag = DietaryTag::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'No Seafood']);

    $cust1 = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Pelanggan Satu', 'latitude' => -6.201, 'longitude' => 106.846]);
    $cust2 = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Pelanggan Dua', 'latitude' => -6.205, 'longitude' => 106.850]);

    $order1 = DailyOrder::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $cust1->id,
        'time_slot_id' => $slot->id,
        'order_date' => '2026-12-21',
        'portions' => 2,
        'status' => DailyOrderStatus::Confirmed,
    ]);
    $order1->dietaryTags()->attach($tag->id, ['kitchen_id' => $kitchen->id]);

    DailyOrder::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $cust2->id,
        'time_slot_id' => $slot->id,
        'order_date' => '2026-12-21',
        'portions' => 1,
        'status' => DailyOrderStatus::Confirmed,
    ]);

    // Generate zones (still unlocked => not printable)
    $batch = $this->actingAs($owner)->postJson('/api/v1/dispatch/generate', [
        'date' => '2026-12-21',
        'time_slot_id' => $slot->id,
    ])->assertOk()->json('data');

    $zoneId = $batch['zones'][0]['id'];

    $this->actingAs($staff)
        ->getJson("/api/v1/labels?date=2026-12-21&time_slot_id={$slot->id}")
        ->assertOk()
        ->assertJsonPath('data.print_data.is_printable', false);

    // Assign courier & Lock batch
    $this->actingAs($owner)->patchJson("/api/v1/dispatch/zones/{$zoneId}/courier", ['courier_id' => $courier->id])->assertOk();
    $this->actingAs($owner)->postJson("/api/v1/dispatch/{$batch['id']}/lock")->assertOk();

    // Kitchen staff can view Labels page & fetch route-synced labels
    $this->actingAs($staff)->get(route('labels.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Labels/index'));

    $normal = $this->actingAs($staff)
        ->getJson("/api/v1/labels?date=2026-12-21&time_slot_id={$slot->id}&reverse_order=0&expand_per_box=0");

    $normal->assertOk()
        ->assertJsonPath('data.print_data.is_printable', true)
        ->assertJsonCount(2, 'data.print_data.labels')
        ->assertJsonPath('data.print_data.labels.0.header_code', 'SIANG | Z1 | K-Budi #01')
        ->assertJsonPath('data.print_data.labels.1.header_code', 'SIANG | Z1 | K-Budi #02');

    // Reverse order & expand per box (2 + 1 = 3 stickers, starting from #02)
    $reversedExpanded = $this->actingAs($staff)
        ->getJson("/api/v1/labels?date=2026-12-21&time_slot_id={$slot->id}&reverse_order=1&expand_per_box=1");

    $reversedExpanded->assertOk()
        ->assertJsonCount(3, 'data.print_data.labels')
        ->assertJsonPath('data.print_data.labels.0.sequence_number', 2);
});

test('courier sees only assigned locked zones, delivers stops 1-by-1 updating dashboard progress, and cannot touch other couriers deliveries', function (): void {
    $kitchen = Kitchen::factory()->dailyOrderOnly()->create();
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);
    $courierA = User::factory()->courier('K-A')->create(['kitchen_id' => $kitchen->id]);
    $courierB = User::factory()->courier('K-B')->create(['kitchen_id' => $kitchen->id]);
    $slot = TimeSlot::factory()->create(['kitchen_id' => $kitchen->id, 'code' => 'SIANG']);

    $cust1 = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Titik 1', 'latitude' => -6.201, 'longitude' => 106.846]);
    $cust2 = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Titik 2', 'latitude' => -6.203, 'longitude' => 106.848]);

    DailyOrder::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $cust1->id,
        'time_slot_id' => $slot->id,
        'order_date' => '2026-12-21',
        'portions' => 1,
        'status' => DailyOrderStatus::Confirmed,
    ]);
    DailyOrder::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $cust2->id,
        'time_slot_id' => $slot->id,
        'order_date' => '2026-12-21',
        'portions' => 2,
        'status' => DailyOrderStatus::Confirmed,
    ]);

    $batch = $this->actingAs($owner)->postJson('/api/v1/dispatch/generate', [
        'date' => '2026-12-21',
        'time_slot_id' => $slot->id,
    ])->assertOk()->json('data');

    $zoneId = $batch['zones'][0]['id'];
    $this->actingAs($owner)->patchJson("/api/v1/dispatch/zones/{$zoneId}/courier", ['courier_id' => $courierA->id])->assertOk();
    $this->actingAs($owner)->postJson("/api/v1/dispatch/{$batch['id']}/lock")->assertOk();

    // Courier B has no zone => Standby
    $this->actingAs($courierB)
        ->getJson('/api/v1/courier/assignments?date=2026-12-21')
        ->assertOk()
        ->assertJsonPath('data.is_standby', true)
        ->assertJsonCount(0, 'data.zones');

    // Courier A sees assigned zone with 2 ordered stops
    $assignments = $this->actingAs($courierA)
        ->getJson('/api/v1/courier/assignments?date=2026-12-21');

    $assignments->assertOk()
        ->assertJsonPath('data.is_standby', false)
        ->assertJsonCount(1, 'data.zones')
        ->assertJsonCount(2, 'data.zones.0.deliveries');

    $stop1Id = $assignments->json('data.zones.0.deliveries.0.id');
    $stop2Id = $assignments->json('data.zones.0.deliveries.1.id');

    // Courier B CANNOT mark Courier A's stop delivered
    $this->actingAs($courierB)
        ->postJson("/api/v1/courier/deliveries/{$stop1Id}/deliver")
        ->assertForbidden();

    // Another kitchen's courier CANNOT access Courier A's stop
    $otherKitchen = Kitchen::factory()->create();
    $otherCourier = User::factory()->courier('K-X')->create(['kitchen_id' => $otherKitchen->id]);
    $this->actingAs($otherCourier)
        ->postJson("/api/v1/courier/deliveries/{$stop1Id}/deliver")
        ->assertNotFound();

    // Courier A marks stop 1 delivered => batch becomes in_progress, dashboard shows 1/2
    $this->actingAs($courierA)
        ->postJson("/api/v1/courier/deliveries/{$stop1Id}/deliver", [
            'delivery_notes' => 'Titip satpam',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'delivered')
        ->assertJsonPath('data.delivery_notes', 'Titip satpam');

    $this->actingAs($owner)
        ->getJson('/api/v1/dashboard?date=2026-12-21')
        ->assertOk()
        ->assertJsonPath('data.metrics.total_boxes', 3)
        ->assertJsonPath('data.metrics.total_stops', 2)
        ->assertJsonPath('data.metrics.delivered_stops', 1)
        ->assertJsonPath('data.batches.0.status', 'in_progress')
        ->assertJsonPath('data.batches.0.zones.0.delivered_stops', 1);

    // Courier A marks stop 2 delivered => zone and batch both transition to completed
    $this->actingAs($courierA)
        ->postJson("/api/v1/courier/deliveries/{$stop2Id}/deliver")
        ->assertOk()
        ->assertJsonPath('data.status', 'delivered');

    $this->actingAs($owner)
        ->getJson('/api/v1/dashboard?date=2026-12-21')
        ->assertOk()
        ->assertJsonPath('data.metrics.delivered_stops', 2)
        ->assertJsonPath('data.batches.0.status', 'completed')
        ->assertJsonPath('data.batches.0.zones.0.status', 'completed')
        ->assertJsonPath('data.batches.0.progress_percent', 100);
});
