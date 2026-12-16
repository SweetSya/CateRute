<?php

namespace App\Services\Reusable;

use App\Models\Kitchen;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class TenantContextService
{
    private static ?int $overrideKitchenId = null;

    /**
     * Resolve the currently active kitchen ID from explicit override or authenticated user.
     */
    public static function resolveKitchenId(): ?int
    {
        if (self::$overrideKitchenId !== null) {
            return self::$overrideKitchenId;
        }

        if (! Auth::hasUser()) {
            return null;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return $user->kitchen_id;
    }

    /**
     * Execute a callback within an explicit kitchen tenant context (useful for jobs, seeders, and CLI).
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function runForKitchen(int|Kitchen $kitchen, callable $callback): mixed
    {
        $previous = self::$overrideKitchenId;
        self::$overrideKitchenId = $kitchen instanceof Kitchen ? $kitchen->id : $kitchen;

        try {
            return $callback();
        } finally {
            self::$overrideKitchenId = $previous;
        }
    }

    /**
     * Clear any manual tenant override.
     */
    public static function clearOverride(): void
    {
        self::$overrideKitchenId = null;
    }

    /**
     * Get the active kitchen ID or throw if no tenant context is active.
     *
     * @throws AuthorizationException
     */
    public function kitchenId(): int
    {
        $kitchenId = self::resolveKitchenId();

        if ($kitchenId === null) {
            throw new AuthorizationException('No active kitchen tenant context.');
        }

        return $kitchenId;
    }

    /**
     * Get the active Kitchen model or throw if unavailable.
     *
     * @throws AuthorizationException
     */
    public function kitchen(): Kitchen
    {
        if (self::$overrideKitchenId === null && Auth::hasUser()) {
            $user = Auth::user();

            if ($user instanceof User && $user->relationLoaded('kitchen') && $user->kitchen instanceof Kitchen) {
                return $user->kitchen;
            }
        }

        $kitchen = Kitchen::query()->find($this->kitchenId());

        if (! $kitchen instanceof Kitchen) {
            throw new AuthorizationException('Active kitchen tenant could not be resolved.');
        }

        return $kitchen;
    }

    public function isSubscriptionEnabled(): bool
    {
        return $this->kitchen()->order_mode->supportsSubscriptions();
    }

    public function isDailyOrderEnabled(): bool
    {
        return $this->kitchen()->order_mode->supportsDailyOrders();
    }
}
