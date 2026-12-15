<?php

namespace App\Contracts;

use App\Models\Ride;

interface RideSeatLockInterface
{
    public function lockForUpdate(int|string $rideId): Ride;

    public function decrementSeats(Ride $ride, int $seats): Ride;

    public function restoreSeats(Ride $ride, int $seats): Ride;
}
