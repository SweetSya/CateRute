<?php

use App\Enums\KitchenOrderMode;
use App\Models\Kitchen;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('login screen renders inertia Auth/login page', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/login'));
});

test('owner logs in and is redirected to dashboard with active kitchen shared props', function (): void {
    $kitchen = Kitchen::factory()->create([
        'name' => 'Dapur Uji',
        'order_mode' => KitchenOrderMode::Hybrid,
    ]);
    $owner = User::factory()->owner()->create([
        'kitchen_id' => $kitchen->id,
        'email' => 'owner@dapur-uji.test',
        'password' => 'secret123',
    ]);

    $this->post(route('login.store'), [
        'email' => 'owner@dapur-uji.test',
        'password' => 'secret123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($owner);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/index')
            ->where('auth.user.kitchen_id', $kitchen->id)
            ->where('auth.kitchen.id', $kitchen->id)
            ->where('auth.kitchen.name', 'Dapur Uji')
            ->where('auth.kitchen.order_mode', 'hybrid'));
});

test('kitchen staff redirects to kitchen sheet and is forbidden from dashboard', function (): void {
    $kitchen = Kitchen::factory()->create();
    $staff = User::factory()->kitchenStaff()->create([
        'kitchen_id' => $kitchen->id,
        'password' => 'secret123',
    ]);

    $this->post(route('login.store'), [
        'email' => $staff->email,
        'password' => 'secret123',
    ])->assertRedirect(route('kitchen-sheet.index'));

    $this->get(route('kitchen-sheet.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('KitchenSheet/index'));

    $this->get(route('dashboard'))->assertForbidden();
});

test('courier redirects to courier workspace and cannot access admin or kitchen routes', function (): void {
    $kitchen = Kitchen::factory()->create();
    $courier = User::factory()->courier('K-Budi')->create([
        'kitchen_id' => $kitchen->id,
        'password' => 'secret123',
    ]);

    $this->post(route('login.store'), [
        'email' => $courier->email,
        'password' => 'secret123',
    ])->assertRedirect(route('courier.index'));

    $this->get(route('courier.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Courier/index')
            ->where('auth.user.courier_code', 'K-Budi'));

    $this->get(route('dashboard'))->assertForbidden();
    $this->get(route('kitchen-sheet.index'))->assertForbidden();
});

test('inactive user or user belonging to an inactive kitchen cannot log in', function (): void {
    $inactiveKitchen = Kitchen::factory()->inactive()->create();
    $userInInactiveKitchen = User::factory()->owner()->create([
        'kitchen_id' => $inactiveKitchen->id,
        'password' => 'secret123',
    ]);

    $this->post(route('login.store'), [
        'email' => $userInInactiveKitchen->email,
        'password' => 'secret123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $activeKitchen = Kitchen::factory()->create();
    $inactiveUser = User::factory()->inactive()->create([
        'kitchen_id' => $activeKitchen->id,
        'password' => 'secret123',
    ]);

    $this->post(route('login.store'), [
        'email' => $inactiveUser->email,
        'password' => 'secret123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authenticated user can log out cleanly', function (): void {
    $user = User::factory()->owner()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
