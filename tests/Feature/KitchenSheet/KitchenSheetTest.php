<?php

use App\Enums\DailyOrderStatus;
use App\Enums\DispatchBatchStatus;
use App\Enums\KitchenOrderMode;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\Delivery;
use App\Models\DietaryTag;
use App\Models\DispatchBatch;
use App\Models\Kitchen;
use App\Models\Subscription;
use App\Models\SubscriptionSkip;
use App\Models\SubscriptionTimeSlot;
use App\Models\TimeSlot;
use App\Models\User;

test('hybrid kitchen sheet combines active subscriptions minus skips and confirmed daily orders with accurate dietary breakdown', function (): void {
    $kitchen = Kitchen::factory()->create(['order_mode' => KitchenOrderMode::Hybrid]);
    $staff = User::factory()->kitchenStaff()->create(['kitchen_id' => $kitchen->id]);
    $slotSiang = TimeSlot::factory()->create(['kitchen_id' => $kitchen->id, 'code' => 'SIANG']);
    $noSpicy = DietaryTag::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Tanpa Pedas']);
    $noShrimp = DietaryTag::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Tanpa Udang']);

    // Monday 2026-12-21
    $targetDate = '2026-12-21';

    // 1. Active subscription customer (standard menu, 2 portions)
    $custStandard = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Ani Standar']);
    $subStandard = Subscription::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $custStandard->id,
        'operating_days' => [1, 2, 3, 4, 5],
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-25',
    ]);
    SubscriptionTimeSlot::factory()->create([
        'kitchen_id' => $kitchen->id,
        'subscription_id' => $subStandard->id,
        'time_slot_id' => $slotSiang->id,
        'portions' => 2,
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-25',
    ]);

    // 2. Active subscription customer with allergy (Tanpa Pedas, 1 portion)
    $custAllergy = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Budi Alergi']);
    $custAllergy->dietaryTags()->attach($noSpicy->id, ['kitchen_id' => $kitchen->id]);
    $subAllergy = Subscription::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $custAllergy->id,
        'operating_days' => [1, 2, 3, 4, 5],
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-25',
    ]);
    SubscriptionTimeSlot::factory()->create([
        'kitchen_id' => $kitchen->id,
        'subscription_id' => $subAllergy->id,
        'time_slot_id' => $slotSiang->id,
        'portions' => 1,
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-25',
    ]);

    // 3. Skipped subscription customer (must NOT appear!)
    $custSkipped = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Citra Skip']);
    $subSkipped = Subscription::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $custSkipped->id,
        'operating_days' => [1, 2, 3, 4, 5],
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-28',
    ]);
    $skippedSlot = SubscriptionTimeSlot::factory()->create([
        'kitchen_id' => $kitchen->id,
        'subscription_id' => $subSkipped->id,
        'time_slot_id' => $slotSiang->id,
        'portions' => 3,
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-28',
    ]);
    SubscriptionSkip::factory()->create([
        'kitchen_id' => $kitchen->id,
        'subscription_id' => $subSkipped->id,
        'subscription_time_slot_id' => $skippedSlot->id,
        'customer_id' => $custSkipped->id,
        'skip_date' => $targetDate,
    ]);

    // 4. Confirmed daily order with custom menu & allergy (Tanpa Udang, 3 portions)
    $custOrder = Customer::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Dedi PO']);
    $confirmedOrder = DailyOrder::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $custOrder->id,
        'time_slot_id' => $slotSiang->id,
        'order_date' => $targetDate,
        'menu_name' => 'Paket Ayam Bakar',
        'portions' => 3,
        'status' => DailyOrderStatus::Confirmed,
    ]);
    $confirmedOrder->dietaryTags()->attach($noShrimp->id, ['kitchen_id' => $kitchen->id]);

    // 5. Pending daily order (must NOT appear!)
    DailyOrder::factory()->create([
        'kitchen_id' => $kitchen->id,
        'customer_id' => $custOrder->id,
        'time_slot_id' => $slotSiang->id,
        'order_date' => $targetDate,
        'portions' => 5,
        'status' => DailyOrderStatus::Pending,
    ]);

    $response = $this->actingAs($staff)->getJson("/api/v1/kitchen-sheet?date={$targetDate}&time_slot_id={$slotSiang->id}");

    $response->assertOk()
        ->assertJsonPath('data.sheet.summary.total_portions', 6)
        ->assertJsonPath('data.sheet.summary.standard_portions', 2)
        ->assertJsonPath('data.sheet.summary.modified_portions', 4)
        ->assertJsonPath('data.sheet.summary.subscription_portions', 3)
        ->assertJsonPath('data.sheet.summary.daily_order_portions', 3)
        ->assertJsonPath('data.sheet.summary.total_stops', 3)
        ->assertJsonCount(2, 'data.sheet.special_items');

    // Idempotent second call creates no duplicates
    $this->actingAs($staff)->getJson("/api/v1/kitchen-sheet?date={$targetDate}&time_slot_id={$slotSiang->id}")
        ->assertOk()
        ->assertJsonPath('data.sheet.summary.total_stops', 3);

    expect(Delivery::query()->withoutGlobalScopes()->count())->toBe(3);

    // Cancelling the daily order while batch is draft removes it on next sync
    $confirmedOrder->update(['status' => DailyOrderStatus::Cancelled]);

    $this->actingAs($staff)->getJson("/api/v1/kitchen-sheet?date={$targetDate}&time_slot_id={$slotSiang->id}")
        ->assertOk()
        ->assertJsonPath('data.sheet.summary.total_portions', 3)
        ->assertJsonPath('data.sheet.summary.total_stops', 2);

    // Once batch is locked, sync does not alter historical deliveries
    DispatchBatch::query()->withoutGlobalScopes()->update(['status' => DispatchBatchStatus::Locked]);
    $confirmedOrder->update(['status' => DailyOrderStatus::Confirmed]);

    $this->actingAs($staff)->getJson("/api/v1/kitchen-sheet?date={$targetDate}&time_slot_id={$slotSiang->id}")
        ->assertOk()
        ->assertJsonPath('data.sheet.summary.total_stops', 2);
});

test('kitchen sheet respects subscription-only and daily-order-only modes and enforces tenant & role isolation', function (): void {
    $dailyKitchen = Kitchen::factory()->dailyOrderOnly()->create();
    $ownerDaily = User::factory()->owner()->create(['kitchen_id' => $dailyKitchen->id]);
    $slotDaily = TimeSlot::factory()->create(['kitchen_id' => $dailyKitchen->id, 'code' => 'SIANG']);
    $custDaily = Customer::factory()->create(['kitchen_id' => $dailyKitchen->id]);

    // Even if a subscription row exists, daily_order mode ignores subscriptions
    $sub = Subscription::factory()->create([
        'kitchen_id' => $dailyKitchen->id,
        'customer_id' => $custDaily->id,
        'operating_days' => [1, 2, 3, 4, 5, 6, 7],
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-25',
    ]);
    SubscriptionTimeSlot::factory()->create([
        'kitchen_id' => $dailyKitchen->id,
        'subscription_id' => $sub->id,
        'time_slot_id' => $slotDaily->id,
        'portions' => 4,
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-25',
    ]);
    DailyOrder::factory()->create([
        'kitchen_id' => $dailyKitchen->id,
        'customer_id' => $custDaily->id,
        'time_slot_id' => $slotDaily->id,
        'order_date' => '2026-12-21',
        'portions' => 2,
        'status' => DailyOrderStatus::Confirmed,
    ]);

    $this->actingAs($ownerDaily)->getJson("/api/v1/kitchen-sheet?date=2026-12-21&time_slot_id={$slotDaily->id}")
        ->assertOk()
        ->assertJsonPath('data.sheet.summary.total_portions', 2)
        ->assertJsonPath('data.sheet.summary.subscription_portions', 0)
        ->assertJsonPath('data.sheet.summary.daily_order_portions', 2);

    // Courier cannot access kitchen sheet
    $courier = User::factory()->courier('K-01')->create(['kitchen_id' => $dailyKitchen->id]);
    $this->actingAs($courier)->getJson('/api/v1/kitchen-sheet')->assertForbidden();

    // Another kitchen cannot request Kitchen A's time_slot_id
    $otherKitchen = Kitchen::factory()->create();
    $otherOwner = User::factory()->owner()->create(['kitchen_id' => $otherKitchen->id]);

    $this->actingAs($otherOwner)
        ->getJson("/api/v1/kitchen-sheet?date=2026-12-21&time_slot_id={$slotDaily->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('time_slot_id');
});
