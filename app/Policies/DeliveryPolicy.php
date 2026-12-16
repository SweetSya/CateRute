<?php

namespace App\Policies;

use App\Models\Delivery;
use App\Models\User;

class DeliveryPolicy
{
    public function deliver(User $user, Delivery $delivery): bool
    {
        if ($user->kitchen_id !== $delivery->kitchen_id) {
            return false;
        }

        if ($user->isManager()) {
            return true;
        }

        $delivery->loadMissing('zone');

        return $user->isCourier()
            && $delivery->zone !== null
            && $delivery->zone->courier_id === $user->id;
    }
}
