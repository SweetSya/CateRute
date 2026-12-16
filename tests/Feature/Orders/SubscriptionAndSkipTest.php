<?php

use App\Models\Customer;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('subscription calculates exact end date and auto-extends precisely per slot vs full-day skip', function (): void {
    $kitchen = Kitchen::factory()->create();
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);
    $customer = Customer::factory()->create(['kitchen_id' => $kitchen->id]);

    $slotPagi = TimeSlot::factory()->create(['kitchen_id' => $kitchen->id, 'code' => 'PAGI']);
    $slotSiang = TimeSlot::factory()->create(['kitchen_id' => $kitchen->id, 'code' => 'SIANG']);

    // Monday 2026-12-21, 5 operating days Mon-Fri => ends Friday 2026-12-25
    $created = $this->actingAs($owner)->postJson('/api/v1/subscriptions', [
        'customer_id' => $customer->id,
        'total_days' => 5,
        'operating_days' => [1, 2, 3, 4, 5],
        'start_date' => '2026-12-21',
        'time_slots' => [
            ['time_slot_id' => $slotPagi->id, 'portions' => 1],
            ['time_slot_id' => $slotSiang->id, 'portions' => 2],
        ],
    ]);

    $created->assertCreated()
        ->assertJsonPath('data.start_date', '2026-12-21')
        ->assertJsonPath('data.end_date', '2026-12-25')
        ->assertJsonCount(2, 'data.time_slots');

    $subId = $created->json('data.id');
    /** @var array<int, array{id: int, time_slot_id: int, end_date: string}> $slots */
    $slots = $created->json('data.time_slots');
    $siangSubSlot = collect($slots)->firstWhere('time_slot_id', $slotSiang->id);
    $pagiSubSlot = collect($slots)->firstWhere('time_slot_id', $slotPagi->id);

    expect($siangSubSlot)->not->toBeNull()->and($pagiSubSlot)->not->toBeNull();

    // 1. Skip ONLY SIANG on Wednesday 2026-12-23 => SIANG extends to Monday 2026-12-28, PAGI stays 2026-12-25
    $afterSingleSkip = $this->actingAs($owner)->postJson("/api/v1/subscriptions/{$subId}/skips", [
        'skip_date' => '2026-12-23',
        'subscription_time_slot_id' => $siangSubSlot['id'],
        'reason' => 'Meeting di luar',
    ]);

    $afterSingleSkip->assertCreated()
        ->assertJsonPath('data.end_date', '2026-12-28');

    $updatedSlots = collect($afterSingleSkip->json('data.time_slots'));
    expect($updatedSlots->firstWhere('id', $pagiSubSlot['id'])['end_date'])->toBe('2026-12-25')
        ->and($updatedSlots->firstWhere('id', $siangSubSlot['id'])['end_date'])->toBe('2026-12-28');

    // 2. Skip FULL DAY on Thursday 2026-12-24 => PAGI extends to Mon 2026-12-28, SIANG extends to Tue 2026-12-29
    $afterFullDaySkip = $this->actingAs($owner)->postJson("/api/v1/subscriptions/{$subId}/skips", [
        'skip_date' => '2026-12-24',
        'subscription_time_slot_id' => null,
        'reason' => 'Cuti keluarga',
    ]);

    $afterFullDaySkip->assertCreated()
        ->assertJsonPath('data.end_date', '2026-12-29')
        ->assertJsonCount(3, 'data.skips');

    $slotsAfterFull = collect($afterFullDaySkip->json('data.time_slots'));
    expect($slotsAfterFull->firstWhere('id', $pagiSubSlot['id'])['end_date'])->toBe('2026-12-28')
        ->and($slotsAfterFull->firstWhere('id', $siangSubSlot['id'])['end_date'])->toBe('2026-12-29');

    // 3. Removing a skip shrinks end_date back accurately
    $firstSkipId = $afterSingleSkip->json('data.skips.0.id');
    $afterRemove = $this->actingAs($owner)->deleteJson("/api/v1/subscription-skips/{$firstSkipId}");
    $afterRemove->assertOk()
        ->assertJsonPath('data.end_date', '2026-12-28')
        ->assertJsonCount(2, 'data.skips');

    // 4. Rejects skip on non-operating day (Saturday 2026-12-26)
    $this->actingAs($owner)->postJson("/api/v1/subscriptions/{$subId}/skips", [
        'skip_date' => '2026-12-26',
    ])->assertUnprocessable()->assertJsonValidationErrors('skip_date');

    // Web pages render cleanly
    $this->actingAs($owner)->get(route('subscriptions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Subscriptions/index'));

    $this->actingAs($owner)->get(route('subscriptions.show', $subId))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Subscriptions/show'));
});

test('subscriptions block cross-kitchen customer and time slot injection', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);

    $customerB = Customer::factory()->create(['kitchen_id' => $kitchenB->id]);
    $slotB = TimeSlot::factory()->create(['kitchen_id' => $kitchenB->id]);

    $this->actingAs($ownerA)->postJson('/api/v1/subscriptions', [
        'customer_id' => $customerB->id,
        'total_days' => 5,
        'operating_days' => [1, 2, 3, 4, 5],
        'start_date' => '2026-12-21',
        'time_slots' => [
            ['time_slot_id' => $slotB->id, 'portions' => 1],
        ],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['customer_id', 'time_slots.0.time_slot_id']);
});
