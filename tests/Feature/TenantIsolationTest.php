<?php

use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Reusable\TenantContextService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('authenticated user only queries records belonging to their own kitchen', function (): void {
    $kitchenA = Kitchen::factory()->create(['name' => 'Kitchen A']);
    $kitchenB = Kitchen::factory()->create(['name' => 'Kitchen B']);

    $userA = User::factory()->create(['kitchen_id' => $kitchenA->id]);
    $userB = User::factory()->create(['kitchen_id' => $kitchenB->id]);

    $customerA = Customer::factory()->create(['kitchen_id' => $kitchenA->id, 'name' => 'Pelanggan A']);
    $customerB = Customer::factory()->create(['kitchen_id' => $kitchenB->id, 'name' => 'Pelanggan B']);

    $slotA = TimeSlot::factory()->create(['kitchen_id' => $kitchenA->id, 'code' => 'SIANG']);
    $slotB = TimeSlot::factory()->create(['kitchen_id' => $kitchenB->id, 'code' => 'SIANG']);

    DailyOrder::factory()->create([
        'kitchen_id' => $kitchenA->id,
        'customer_id' => $customerA->id,
        'time_slot_id' => $slotA->id,
    ]);
    DailyOrder::factory()->create([
        'kitchen_id' => $kitchenB->id,
        'customer_id' => $customerB->id,
        'time_slot_id' => $slotB->id,
    ]);

    $this->actingAs($userA);

    expect(Customer::query()->pluck('id')->all())->toBe([$customerA->id])
        ->and(TimeSlot::query()->pluck('id')->all())->toBe([$slotA->id])
        ->and(DailyOrder::query()->count())->toBe(1)
        ->and(Customer::query()->find($customerB->id))->toBeNull();

    $this->actingAs($userB);

    expect(Customer::query()->pluck('id')->all())->toBe([$customerB->id])
        ->and(Customer::query()->find($customerA->id))->toBeNull();
});

test('creating a domain model automatically assigns kitchen_id from authenticated user and forbids changing it', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $userA = User::factory()->create(['kitchen_id' => $kitchenA->id]);

    $this->actingAs($userA);

    $slot = TimeSlot::query()->create([
        'code' => 'PAGI',
        'name' => 'Kloter Pagi',
        'start_time' => '06:30:00',
        'end_time' => '08:30:00',
        'sort_order' => 1,
    ]);

    expect($slot->kitchen_id)->toBe($kitchenA->id);

    expect(fn () => $slot->update(['kitchen_id' => $kitchenB->id]))
        ->toThrow(LogicException::class);
});

test('tenant context service scopes callback execution cleanly and restores previous context', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();

    Customer::factory()->create(['kitchen_id' => $kitchenA->id]);
    Customer::factory()->count(2)->create(['kitchen_id' => $kitchenB->id]);

    $countA = TenantContextService::runForKitchen($kitchenA, fn (): int => Customer::query()->count());
    $countB = TenantContextService::runForKitchen($kitchenB, fn (): int => Customer::query()->count());

    expect($countA)->toBe(1)
        ->and($countB)->toBe(2)
        ->and(TenantContextService::resolveKitchenId())->toBeNull()
        ->and(Customer::query()->count())->toBe(3);
});

test('api routes reject users whose kitchen is inactive', function (): void {
    Storage::fake('local');

    $inactiveKitchen = Kitchen::factory()->inactive()->create();
    $user = User::factory()->create(['kitchen_id' => $inactiveKitchen->id]);

    $response = $this->actingAs($user)->postJson('/api/v1/files', [
        'file' => UploadedFile::fake()->image('logo.png'),
        'folder' => 'branding',
    ]);

    $response->assertForbidden();
});
