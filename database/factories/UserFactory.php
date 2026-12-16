<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Kitchen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kitchen_id' => Kitchen::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '62813'.fake()->numerify('########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Admin,
            'courier_code' => null,
            'max_boxes_override' => null,
            'max_stops_override' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'email_verified_at' => null,
        ]);
    }

    public function owner(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Owner,
        ]);
    }

    public function kitchenStaff(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::KitchenStaff,
        ]);
    }

    public function courier(?string $code = null): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Courier,
            'courier_code' => $code ?? 'K-'.Str::upper(Str::random(4)),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
