<?php

namespace App\Policies;

use App\Models\DailyOrder;
use App\Models\User;

class DailyOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, DailyOrder $dailyOrder): bool
    {
        return $user->isManager() && $user->kitchen_id === $dailyOrder->kitchen_id;
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, DailyOrder $dailyOrder): bool
    {
        return $user->isManager() && $user->kitchen_id === $dailyOrder->kitchen_id;
    }

    public function delete(User $user, DailyOrder $dailyOrder): bool
    {
        return $user->isManager() && $user->kitchen_id === $dailyOrder->kitchen_id;
    }
}
