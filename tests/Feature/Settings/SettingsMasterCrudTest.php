<?php

use App\Enums\UserRole;
use App\Models\DietaryTag;
use App\Models\Kitchen;
use App\Models\SubscriptionPlan;
use App\Models\TimeSlot;
use App\Models\User;

test('time slots CRUD works and allows identical codes across different kitchens while blocking cross-kitchen access', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);
    $ownerB = User::factory()->owner()->create(['kitchen_id' => $kitchenB->id]);

    $createA = $this->actingAs($ownerA)->postJson('/api/v1/settings/time-slots', [
        'code' => 'siang',
        'name' => 'Kloter Siang A',
        'start_time' => '10:30',
        'end_time' => '12:30',
        'sort_order' => 1,
    ]);

    $createA->assertCreated()
        ->assertJsonPath('data.code', 'SIANG');

    $slotAId = $createA->json('data.id');

    // Same kitchen cannot duplicate SIANG
    $this->actingAs($ownerA)->postJson('/api/v1/settings/time-slots', [
        'code' => 'SIANG',
        'name' => 'Duplikat',
        'start_time' => '10:30',
        'end_time' => '12:30',
    ])->assertUnprocessable()->assertJsonValidationErrors('code');

    // Different kitchen CAN have its own SIANG
    $this->actingAs($ownerB)->postJson('/api/v1/settings/time-slots', [
        'code' => 'SIANG',
        'name' => 'Kloter Siang B',
        'start_time' => '11:00',
        'end_time' => '13:00',
    ])->assertCreated();

    // Kitchen B cannot modify or delete Kitchen A's time slot
    $this->actingAs($ownerB)->putJson("/api/v1/settings/time-slots/{$slotAId}", [
        'code' => 'HACKED',
        'name' => 'Hacked',
        'start_time' => '09:00',
        'end_time' => '10:00',
    ])->assertNotFound();

    $this->actingAs($ownerB)->deleteJson("/api/v1/settings/time-slots/{$slotAId}")
        ->assertNotFound();

    // Kitchen A can update & delete its own unused time slot
    $this->actingAs($ownerA)->putJson("/api/v1/settings/time-slots/{$slotAId}", [
        'code' => 'SIANG',
        'name' => 'Kloter Siang Updated',
        'start_time' => '10:00',
        'end_time' => '12:00',
        'is_active' => true,
    ])->assertOk()->assertJsonPath('data.name', 'Kloter Siang Updated');

    $this->actingAs($ownerA)->deleteJson("/api/v1/settings/time-slots/{$slotAId}")
        ->assertOk();

    expect(TimeSlot::query()->withoutGlobalScopes()->find($slotAId))->toBeNull();
});

test('dietary tags and subscription plans enforce strict kitchen tenant isolation', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);
    $ownerB = User::factory()->owner()->create(['kitchen_id' => $kitchenB->id]);

    $tagA = DietaryTag::factory()->create(['kitchen_id' => $kitchenA->id, 'name' => 'Tanpa Pedas']);
    $planA = SubscriptionPlan::factory()->create(['kitchen_id' => $kitchenA->id, 'name' => 'Paket 10 Hari']);

    // Kitchen B can create tag with same name
    $this->actingAs($ownerB)->postJson('/api/v1/settings/dietary-tags', [
        'name' => 'Tanpa Pedas',
        'color' => 'amber',
    ])->assertCreated();

    // Kitchen B cannot mutate Kitchen A's tag or plan
    $this->actingAs($ownerB)->deleteJson("/api/v1/settings/dietary-tags/{$tagA->id}")->assertNotFound();
    $this->actingAs($ownerB)->deleteJson("/api/v1/settings/subscription-plans/{$planA->id}")->assertNotFound();

    // Kitchen A can create & update its plan
    $planResponse = $this->actingAs($ownerA)->postJson('/api/v1/settings/subscription-plans', [
        'name' => 'Paket Diet 20 Hari',
        'total_days' => 20,
        'default_operating_days' => [1, 2, 3, 4, 5, 6],
        'default_portions' => 2,
        'price' => 950000,
    ]);

    $planResponse->assertCreated()->assertJsonPath('data.price', 950000);
});

test('team members CRUD binds new accounts to active kitchen and blocks cross-kitchen or self-deletion', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);
    $ownerB = User::factory()->owner()->create(['kitchen_id' => $kitchenB->id]);

    // Owner A creates courier in Kitchen A
    $createCourier = $this->actingAs($ownerA)->postJson('/api/v1/settings/team-members', [
        'name' => 'Kurir Andi',
        'email' => 'andi@kitchen-a.test',
        'phone' => '6281211112222',
        'password' => 'secret123',
        'role' => UserRole::Courier->value,
        'courier_code' => 'K-Andi',
        'max_boxes_override' => 25,
    ]);

    $createCourier->assertCreated()
        ->assertJsonPath('data.kitchen_id', $kitchenA->id)
        ->assertJsonPath('data.courier_code', 'K-Andi');

    $courierAId = $createCourier->json('data.id');

    // Owner B cannot update or delete Owner A's courier
    $this->actingAs($ownerB)->putJson("/api/v1/settings/team-members/{$courierAId}", [
        'name' => 'Hijacked',
        'email' => 'andi@kitchen-a.test',
        'role' => UserRole::Courier->value,
        'courier_code' => 'K-Hijack',
    ])->assertForbidden();

    $this->actingAs($ownerB)->deleteJson("/api/v1/settings/team-members/{$courierAId}")
        ->assertForbidden();

    // Owner A cannot delete themselves or demote the last active owner
    $this->actingAs($ownerA)->deleteJson("/api/v1/settings/team-members/{$ownerA->id}")
        ->assertUnprocessable();

    $this->actingAs($ownerA)->putJson("/api/v1/settings/team-members/{$ownerA->id}", [
        'name' => $ownerA->name,
        'email' => $ownerA->email,
        'role' => UserRole::Admin->value,
        'is_active' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('role');

    // Owner A can delete their courier
    $this->actingAs($ownerA)->deleteJson("/api/v1/settings/team-members/{$courierAId}")
        ->assertOk();
});
