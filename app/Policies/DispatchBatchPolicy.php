<?php

namespace App\Policies;

use App\Models\DispatchBatch;
use App\Models\User;

class DispatchBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function manage(User $user, DispatchBatch $dispatchBatch): bool
    {
        return $user->isManager() && $user->kitchen_id === $dispatchBatch->kitchen_id;
    }
}
