<?php

namespace App\Enums;

enum KitchenOrderMode: string
{
    case Subscription = 'subscription';
    case DailyOrder = 'daily_order';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Subscription => 'Langganan Tetap',
            self::DailyOrder => 'Order Harian',
            self::Hybrid => 'Hybrid',
        };
    }

    public function supportsSubscriptions(): bool
    {
        return $this === self::Subscription || $this === self::Hybrid;
    }

    public function supportsDailyOrders(): bool
    {
        return $this === self::DailyOrder || $this === self::Hybrid;
    }
}
