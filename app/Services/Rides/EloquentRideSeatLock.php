<?php

namespace App\Services\Rides;

use App\Contracts\RideSeatLockInterface;
use App\Exceptions\InsufficientSeatsException;
use App\Models\Ride;

class EloquentRideSeatLock implements RideSeatLockInterface
{
    public function lockForUpdate(int|string $rideId): Ride
    {
        return Ride::with('vehicle')
            ->where('id', $rideId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function decrementSeats(Ride $ride, int $seats): Ride
    {
        if ($ride->status !== 'OPEN' || $seats < 1 || $ride->available_seats < $seats) {
            throw new InsufficientSeatsException('Not enough available seats');
        }

        $ride->decrement('available_seats', $seats);

        return $ride->fresh();
    }

    public function restoreSeats(Ride $ride, int $seats): Ride
    {
        if ($seats > 0 && $ride->status === 'OPEN') {
            $ride->increment('available_seats', $seats);
        }

        return $ride->fresh();
    }
}
