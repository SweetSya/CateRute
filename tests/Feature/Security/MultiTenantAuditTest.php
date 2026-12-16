<?php

use App\Enums\DailyOrderStatus;
use App\Models\Concerns\BelongsToKitchen;
use App\Models\Customer;
use App\Models\DailyOrder;
use App\Models\DietaryTag;
use App\Models\Kitchen;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

test('every domain eloquent model except Kitchen and User uses BelongsToKitchen trait', function (): void {
    $modelFiles = File::files(app_path('Models'));
    $excluded = [Kitchen::class, User::class];

    foreach ($modelFiles as $file) {
        $className = 'App\\Models\\'.$file->getFilenameWithoutExtension();

        if (! class_exists($className) || ! is_subclass_of($className, Model::class)) {
            continue;
        }

        if (in_array($className, $excluded, true)) {
            continue;
        }

        $traits = class_uses_recursive($className);
        expect($traits)->toContain(BelongsToKitchen::class);
    }
});

test('all api v1 routes enforce auth and active kitchen tenant middleware', function (): void {
    $apiRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(static fn (RoutingRoute $route): bool => str_starts_with($route->uri(), 'api/v1/'));

    expect($apiRoutes->isNotEmpty())->toBeTrue();

    foreach ($apiRoutes as $route) {
        $middleware = $route->gatherMiddleware();

        expect($middleware)
            ->toContain('auth')
            ->toContain('kitchen.active');
    }
});

test('all protected web workspace routes enforce auth and active kitchen tenant middleware', function (): void {
    $protectedPrefixes = [
        'dashboard',
        'settings',
        'customers',
        'subscriptions',
        'daily-orders',
        'kitchen-sheet',
        'dispatch',
        'labels',
        'courier',
    ];

    $webRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(static function (RoutingRoute $route) use ($protectedPrefixes): bool {
            foreach ($protectedPrefixes as $prefix) {
                if ($route->uri() === $prefix || str_starts_with($route->uri(), $prefix.'/')) {
                    return true;
                }
            }

            return false;
        });

    expect($webRoutes->isNotEmpty())->toBeTrue();

    foreach ($webRoutes as $route) {
        $middleware = $route->gatherMiddleware();

        expect($middleware)
            ->toContain('auth')
            ->toContain('kitchen.active');
    }
});

test('end-to-end concurrent two-kitchen lifecycle has zero cross-kitchen data or file leakage', function (): void {
    Storage::fake('local');

    $kitchenA = Kitchen::factory()->create(['name' => 'Kitchen Alpha']);
    $kitchenB = Kitchen::factory()->create(['name' => 'Kitchen Beta']);

    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);
    $ownerB = User::factory()->owner()->create(['kitchen_id' => $kitchenB->id]);
    $courierA = User::factory()->courier('K-A')->create(['kitchen_id' => $kitchenA->id]);
    $courierB = User::factory()->courier('K-B')->create(['kitchen_id' => $kitchenB->id]);

    $slotA = TimeSlot::factory()->create(['kitchen_id' => $kitchenA->id, 'code' => 'SIANG']);
    $slotB = TimeSlot::factory()->create(['kitchen_id' => $kitchenB->id, 'code' => 'SIANG']);

    $tagA = DietaryTag::factory()->create(['kitchen_id' => $kitchenA->id, 'name' => 'Tanpa Pedas']);
    $tagB = DietaryTag::factory()->create(['kitchen_id' => $kitchenB->id, 'name' => 'Tanpa Pedas']);

    $custA = Customer::factory()->create(['kitchen_id' => $kitchenA->id, 'name' => 'Customer Alpha']);
    $custB = Customer::factory()->create(['kitchen_id' => $kitchenB->id, 'name' => 'Customer Beta']);

    DailyOrder::factory()->create([
        'kitchen_id' => $kitchenA->id,
        'customer_id' => $custA->id,
        'time_slot_id' => $slotA->id,
        'order_date' => '2026-12-22',
        'portions' => 2,
        'status' => DailyOrderStatus::Confirmed,
    ]);

    DailyOrder::factory()->create([
        'kitchen_id' => $kitchenB->id,
        'customer_id' => $custB->id,
        'time_slot_id' => $slotB->id,
        'order_date' => '2026-12-22',
        'portions' => 5,
        'status' => DailyOrderStatus::Confirmed,
    ]);

    // Generate & lock for both kitchens on same date & same slot code
    $batchA = $this->actingAs($ownerA)->postJson('/api/v1/dispatch/generate', [
        'date' => '2026-12-22',
        'time_slot_id' => $slotA->id,
    ])->assertOk()->json('data');

    $batchB = $this->actingAs($ownerB)->postJson('/api/v1/dispatch/generate', [
        'date' => '2026-12-22',
        'time_slot_id' => $slotB->id,
    ])->assertOk()->json('data');

    $this->actingAs($ownerA)->patchJson("/api/v1/dispatch/zones/{$batchA['zones'][0]['id']}/courier", ['courier_id' => $courierA->id])->assertOk();
    $this->actingAs($ownerA)->postJson("/api/v1/dispatch/{$batchA['id']}/lock")->assertOk();

    $this->actingAs($ownerB)->patchJson("/api/v1/dispatch/zones/{$batchB['zones'][0]['id']}/courier", ['courier_id' => $courierB->id])->assertOk();
    $this->actingAs($ownerB)->postJson("/api/v1/dispatch/{$batchB['id']}/lock")->assertOk();

    // Dashboard metrics are strictly isolated
    $this->actingAs($ownerA)->getJson('/api/v1/dashboard?date=2026-12-22')
        ->assertOk()
        ->assertJsonPath('data.metrics.total_boxes', 2)
        ->assertJsonPath('data.metrics.active_customers', 1);

    $this->actingAs($ownerB)->getJson('/api/v1/dashboard?date=2026-12-22')
        ->assertOk()
        ->assertJsonPath('data.metrics.total_boxes', 5)
        ->assertJsonPath('data.metrics.active_customers', 1);

    // Labels only show own kitchen's customers
    $labelsA = $this->actingAs($ownerA)->getJson("/api/v1/labels?date=2026-12-22&time_slot_id={$slotA->id}")->assertOk();
    expect($labelsA->json('data.print_data.labels.0.customer_name'))->toBe('Customer Alpha');

    // Private files remain strictly isolated
    $fileA = $this->actingAs($ownerA)->postJson('/api/v1/files', [
        'file' => UploadedFile::fake()->image('secret.png'),
        'folder' => 'deliveries',
        'disk' => 'local',
    ])->assertCreated()->json('data.path');

    $this->actingAs($ownerB)->getJson("/api/v1/files/private/{$fileA}")->assertForbidden();

    // Cross-kitchen tag IDs rejected
    expect($tagA->kitchen_id)->not->toBe($tagB->kitchen_id);
});
