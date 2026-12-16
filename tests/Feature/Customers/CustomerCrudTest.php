<?php

use App\Models\Customer;
use App\Models\DietaryTag;
use App\Models\Kitchen;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('owner can access customer pages and perform full customer CRUD with dietary tags', function (): void {
    $kitchen = Kitchen::factory()->create();
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);
    $noSpicy = DietaryTag::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'Tanpa Pedas']);
    $noSeafood = DietaryTag::factory()->create(['kitchen_id' => $kitchen->id, 'name' => 'No Seafood']);

    $this->actingAs($owner)
        ->get(route('customers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Customers/index'));

    $this->actingAs($owner)
        ->get(route('customers.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Customers/create'));

    $created = $this->actingAs($owner)->postJson('/api/v1/customers', [
        'name' => 'Budi Pelanggan',
        'phone' => '0812-3456-7890',
        'address' => 'Jl. Sudirman No. 12, Jakarta Pusat',
        'landmark' => 'Pagar hitam depan apotek',
        'latitude' => -6.2087634,
        'longitude' => 106.8455990,
        'dietary_tag_ids' => [$noSpicy->id, $noSeafood->id],
        'dietary_notes' => 'Nasi setengah',
        'is_vip' => true,
    ]);

    $created->assertCreated()
        ->assertJsonPath('data.phone', '6281234567890')
        ->assertJsonPath('data.is_vip', true)
        ->assertJsonCount(2, 'data.dietary_tags');

    $customerId = $created->json('data.id');

    $this->actingAs($owner)
        ->get(route('customers.show', $customerId))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Customers/show')
            ->where('customerId', $customerId));

    $this->actingAs($owner)
        ->get(route('customers.edit', $customerId))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Customers/edit')
            ->where('customerId', $customerId));

    // Search & filter
    $this->actingAs($owner)
        ->getJson('/api/v1/customers?search=Budi&is_vip=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 1);

    // Update
    $this->actingAs($owner)->putJson("/api/v1/customers/{$customerId}", [
        'name' => 'Budi Updated',
        'phone' => '081299998888',
        'address' => 'Jl. Thamrin No. 5',
        'latitude' => -6.1950000,
        'longitude' => 106.8230000,
        'dietary_tag_ids' => [$noSpicy->id],
        'is_vip' => false,
        'is_active' => true,
    ])->assertOk()
        ->assertJsonPath('data.name', 'Budi Updated')
        ->assertJsonCount(1, 'data.dietary_tags');

    // Soft delete
    $this->actingAs($owner)->deleteJson("/api/v1/customers/{$customerId}")
        ->assertOk();

    expect(Customer::query()->withoutGlobalScopes()->withTrashed()->find($customerId)?->trashed())
        ->toBeTrue();
});

test('customer endpoints enforce strict multi-tenant isolation on records and dietary tags', function (): void {
    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $ownerA = User::factory()->owner()->create(['kitchen_id' => $kitchenA->id]);
    $ownerB = User::factory()->owner()->create(['kitchen_id' => $kitchenB->id]);

    $customerA = Customer::factory()->create(['kitchen_id' => $kitchenA->id]);
    $tagB = DietaryTag::factory()->create(['kitchen_id' => $kitchenB->id, 'name' => 'Tag Kitchen B']);

    // Kitchen A cannot attach Kitchen B's dietary tag
    $this->actingAs($ownerA)->postJson('/api/v1/customers', [
        'name' => 'Cross Tenant Test',
        'phone' => '08123456789',
        'address' => 'Jl. Test',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'dietary_tag_ids' => [$tagB->id],
    ])->assertUnprocessable()->assertJsonValidationErrors('dietary_tag_ids.0');

    // Kitchen B cannot view, edit, or delete Kitchen A's customer
    $this->actingAs($ownerB)->get(route('customers.show', $customerA->id))->assertNotFound();
    $this->actingAs($ownerB)->getJson("/api/v1/customers/{$customerA->id}")->assertNotFound();
    $this->actingAs($ownerB)->deleteJson("/api/v1/customers/{$customerA->id}")->assertNotFound();

    // Courier cannot access customers
    $courier = User::factory()->courier('K-01')->create(['kitchen_id' => $kitchenA->id]);
    $this->actingAs($courier)->get(route('customers.index'))->assertForbidden();
    $this->actingAs($courier)->getJson('/api/v1/customers')->assertForbidden();
});

test('coordinate parse endpoint extracts direct links, resolves allow-listed Google Maps short links, and rejects SSRF hosts', function (): void {
    $kitchen = Kitchen::factory()->create();
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);

    // Direct URL
    $this->actingAs($owner)->postJson('/api/v1/coordinates/parse', [
        'input' => 'https://maps.google.com/?q=-6.2087634,106.8455990',
    ])->assertOk()
        ->assertJsonPath('data.latitude', -6.2087634)
        ->assertJsonPath('data.longitude', 106.845599);

    // Allow-listed short link redirect (faked)
    Http::fake([
        'https://maps.app.goo.gl/*' => Http::response('', 302, [
            'Location' => 'https://www.google.com/maps/place/Test/@-6.1753924,106.8271528,17z',
        ]),
    ]);

    $this->actingAs($owner)->postJson('/api/v1/coordinates/parse', [
        'input' => 'https://maps.app.goo.gl/abc123XYZ',
    ])->assertOk()
        ->assertJsonPath('data.latitude', -6.1753924)
        ->assertJsonPath('data.longitude', 106.8271528);

    // Non-allowlisted internal/SSRF URL is rejected without calling HTTP
    $this->actingAs($owner)->postJson('/api/v1/coordinates/parse', [
        'input' => 'http://169.254.169.254/latest/meta-data/',
    ])->assertUnprocessable();
});
