<?php

namespace App\Enums;

enum DeliverySourceType: string
{
    case Subscription = 'subscription';
    case DailyOrder = 'daily_order';
}
