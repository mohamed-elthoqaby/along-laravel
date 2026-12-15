<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function own(User $user, Vehicle $vehicle): bool
    {
        return $vehicle->owner_id === $user->id;
    }
}
