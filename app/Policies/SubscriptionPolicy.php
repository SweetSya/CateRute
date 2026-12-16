<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $user->isManager() && $user->kitchen_id === $subscription->kitchen_id;
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Subscription $subscription): bool
    {
        return $user->isManager() && $user->kitchen_id === $subscription->kitchen_id;
    }

    public function delete(User $user, Subscription $subscription): bool
    {
        return $user->isManager() && $user->kitchen_id === $subscription->kitchen_id;
    }
}
