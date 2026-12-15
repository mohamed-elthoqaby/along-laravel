<?php

namespace App\Policies;

use App\Models\Ride;
use App\Models\User;

class RidePolicy
{
    public function manage(User $user, Ride $ride): bool
    {
        return $ride->driver_id === $user->id;
    }

    public function cancel(User $user, Ride $ride): bool
    {
        return $ride->driver_id === $user->id || $user->role === 'ADMIN';
    }
}
