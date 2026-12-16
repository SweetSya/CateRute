<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->isManager() && $user->kitchen_id === $customer->kitchen_id;
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->isManager() && $user->kitchen_id === $customer->kitchen_id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->isManager() && $user->kitchen_id === $customer->kitchen_id;
    }
}
