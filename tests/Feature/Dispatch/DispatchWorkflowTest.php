<?php

use App\Enums\DailyOrderStatus;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('owner can generate zones, assign couriers, reorder stops, move delivery between zones, preview GMaps URLs, and lock/unlock route', function (): void {
    $kitchen = Kitchen::factory()->dailyOrderOnly()->create([
        'latitude' => -6.2087634,
        'longitude' => 106.8455990,
        'default_max_boxes_per_zone' => 3,
        'default_max_stops_per_zone' => 2,
        'default_max_cluster_radius_km' => 10.0,
    ]);
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);
    $courier1 = User::factory()->courier('K-Budi')->create(['kitchen_id' => $kitchen->id]);
    $slot = TimeSlot::factory()->create(['kitchen_id' => $kitchen->id, 'code' => 'SIANG']);

    $coords = [
        [-6.2010, 106.8500],
        [-6.2020, 106.8520],
        [-6.2200, 106.8200],
        [-6.2210, 106.8180],
    ];

    foreach ($coords as $i => [$lat, $lng]) {
        $customer = Customer::factory()->create([
            'kitchen_id' => $kitchen->id,
            'name' => 'Pelanggan '.($i + 1),
            'latitude' => $lat,
            'longitude' => $lng,
        ]);
        DailyOrder::factory()->create([
            'kitchen_id' => $kitchen->id,
            'customer_id' => $customer->id,
            'time_slot_id' => $slot->id,
            'order_date' => '2026-12-21',
            'portions' => 1,
            'status' => DailyOrderStatus::Confirmed,
        ]);
    }

    // Web page renders
    $this->actingAs($owner)
        ->get(route('dispatch.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dispatch/index'));

    // 1. Generate Auto-Zoning (4 stops with max_stops=2 => 2 zones)
    $generated = $this->actingAs($owner)->postJson('/api/v1/dispatch/generate', [
        'date' => '2026-12-21',
        'time_slot_id' => $slot->id,
    ]);

    $generated->assertOk()
        ->assertJsonPath('data.status', 'zoned')
        ->assertJsonPath('data.total_zones', 2)
        ->assertJsonPath('data.total_stops', 4)
        ->assertJsonCount(2, 'data.zones');

    $batchId = $generated->json('data.id');
    $zone1 = $generated->json('data.zones.0');
    $zone2 = $generated->json('data.zones.1');

    // Verify pure coordinate Google Maps preview URLs are included
    expect($zone1['preview_maps_urls'])->toHaveCount(1)
        ->and($zone1['preview_maps_urls'][0]['url'])->toStartWith('https://www.google.com/maps/dir/-6.2087634,106.8455990/');

    // 2. Assign courier to Z1
    $this->actingAs($owner)
        ->patchJson("/api/v1/dispatch/zones/{$zone1['id']}/courier", [
            'courier_id' => $courier1->id,
        ])
        ->assertOk()
        ->assertJsonPath('data.zones.0.courier_id', $courier1->id);

    // 3. Reorder stops inside Z1 (reverse order)
    $zone1DeliveryIds = array_reverse(array_column($zone1['deliveries'], 'id'));
    $reordered = $this->actingAs($owner)
        ->patchJson("/api/v1/dispatch/zones/{$zone1['id']}/reorder", [
            'delivery_ids' => $zone1DeliveryIds,
        ]);

    $reordered->assertOk()
        ->assertJsonPath('data.zones.0.is_manually_adjusted', true)
        ->assertJsonPath('data.zones.0.deliveries.0.id', $zone1DeliveryIds[0]);

    // 4. Move one delivery from Z1 to Z2
    $movedDeliveryId = $zone1DeliveryIds[0];
    $moved = $this->actingAs($owner)
        ->patchJson("/api/v1/dispatch/deliveries/{$movedDeliveryId}/move", [
            'target_zone_id' => $zone2['id'],
        ]);

    $moved->assertOk()
        ->assertJsonPath('data.zones.0.total_stops', 1)
        ->assertJsonPath('data.zones.1.total_stops', 3);

    // 5. Lock batch
    $this->actingAs($owner)
        ->postJson("/api/v1/dispatch/{$batchId}/lock")
        ->assertOk()
        ->assertJsonPath('data.status', 'locked');

    // While locked, reordering is rejected
    $this->actingAs($owner)
        ->patchJson("/api/v1/dispatch/zones/{$zone2['id']}/reorder", [
            'delivery_ids' => array_column($moved->json('data.zones.1.deliveries'), 'id'),
        ])
        ->assertUnprocessable();

    // 6. Unlock batch before deliveries start
    $this->actingAs($owner)
        ->postJson("/api/v1/dispatch/{$batchId}/unlock")
        ->assertOk()
        ->assertJsonPath('data.status', 'zoned');
});

test('dispatch endpoints strictly enforce kitchen tenant isolation', function (): void {
    $kitchenA = Kitchen::factory()->dailyOrderOnly()->create();
    $kitchenB = Kitchen::factory()->dailyOrderOnly()->create();
    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);
    $ownerB = User::factory()->owner()->create(['kitchen_id' => $kitchenB->id]);
    $courierB = User::factory()->courier('K-B')->create(['kitchen_id' => $kitchenB->id]);

    $slotA = TimeSlot::factory()->create(['kitchen_id' => $kitchenA->id]);
    $custA = Customer::factory()->create(['kitchen_id' => $kitchenA->id]);
    DailyOrder::factory()->create([
        'kitchen_id' => $kitchenA->id,
        'customer_id' => $custA->id,
        'time_slot_id' => $slotA->id,
        'order_date' => '2026-12-21',
        'status' => DailyOrderStatus::Confirmed,
    ]);

    $batchA = $this->actingAs($ownerA)->postJson('/api/v1/dispatch/generate', [
        'date' => '2026-12-21',
        'time_slot_id' => $slotA->id,
    ])->assertOk()->json('data');

    $zoneAId = $batchA['zones'][0]['id'];

    // Owner A cannot assign Kitchen B's courier
    $this->actingAs($ownerA)
        ->patchJson("/api/v1/dispatch/zones/{$zoneAId}/courier", [
            'courier_id' => $courierB->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('courier_id');

    // Owner B cannot lock Kitchen A's batch or assign courier to Kitchen A's zone
    $this->actingAs($ownerB)
        ->postJson("/api/v1/dispatch/{$batchA['id']}/lock")
        ->assertNotFound();

    $this->actingAs($ownerB)
        ->patchJson("/api/v1/dispatch/zones/{$zoneAId}/courier", [
            'courier_id' => $courierB->id,
        ])
        ->assertNotFound();
});
