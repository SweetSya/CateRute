<?php

use App\Enums\KitchenOrderMode;
use App\Enums\LabelFormat;
use App\Models\Kitchen;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('owner can open settings page and update kitchen profile, order mode, coordinates via share link, and logo', function (): void {
    Storage::fake('public');

    $kitchen = Kitchen::factory()->create([
        'name' => 'Dapur Lama',
        'order_mode' => KitchenOrderMode::Subscription,
    ]);
    $owner = User::factory()->owner()->create(['kitchen_id' => $kitchen->id]);

    $this->actingAs($owner)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Settings/index'));

    $response = $this->actingAs($owner)->postJson('/api/v1/settings/kitchen', [
        'name' => 'Dapur Baru Sejahtera',
        'order_mode' => KitchenOrderMode::DailyOrder->value,
        'phone' => '6281234567890',
        'address' => 'Jl. Merdeka No. 99',
        'maps_url' => 'https://maps.google.com/?q=-6.2146200,106.8451300',
        'timezone' => 'Asia/Jakarta',
        'cutoff_time' => '19:30',
        'default_max_boxes_per_zone' => 25,
        'default_max_stops_per_zone' => 18,
        'default_max_cluster_radius_km' => 6.5,
        'default_label_format' => LabelFormat::Sticker50x30->value,
        'logo' => UploadedFile::fake()->image('brand.png'),
    ]);

    $response->assertOk()
        ->assertJsonPath('data.name', 'Dapur Baru Sejahtera')
        ->assertJsonPath('data.order_mode', 'daily_order')
        ->assertJsonPath('data.latitude', -6.21462)
        ->assertJsonPath('data.longitude', 106.84513)
        ->assertJsonPath('data.default_max_boxes_per_zone', 25);

    $kitchen->refresh();

    expect($kitchen->logo_path)->toStartWith("kitchens/{$kitchen->id}/branding/")
        ->and(Storage::disk('public')->exists((string) $kitchen->logo_path))->toBeTrue();
});

test('courier and kitchen staff cannot access settings page or settings APIs', function (): void {
    $kitchen = Kitchen::factory()->create();
    $courier = User::factory()->courier('K-01')->create(['kitchen_id' => $kitchen->id]);
    $staff = User::factory()->kitchenStaff()->create(['kitchen_id' => $kitchen->id]);

    $this->actingAs($courier)->get(route('settings.index'))->assertForbidden();
    $this->actingAs($courier)->getJson('/api/v1/settings/kitchen')->assertForbidden();

    $this->actingAs($staff)->get(route('settings.index'))->assertForbidden();
    $this->actingAs($staff)->getJson('/api/v1/settings/time-slots')->assertForbidden();
});
