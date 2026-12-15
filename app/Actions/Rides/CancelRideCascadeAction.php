<?php

namespace App\Actions\Rides;

use App\Contracts\RideSeatLockInterface;
use App\Models\Booking;
use App\Models\Ride;
use App\Models\StandbyRequest;
use Illuminate\Support\Facades\DB;

class CancelRideCascadeAction
{
    public function __construct(
        private readonly RideSeatLockInterface $seatLock,
    ) {}

    public function __invoke(Ride $ride): Ride
    {
        return DB::transaction(function () use ($ride) {
            $locked = $this->seatLock->lockForUpdate($ride->id);

            $locked->update([
                'status' => 'CANCELLED',
                'available_seats' => 0,
                'driver_lat' => null,
                'driver_lng' => null,
                'driver_heading' => null,
                'live_location_sharing_enabled' => false,
                'driver_location_updated_at' => null,
            ]);

            Booking::where('ride_id', $locked->id)
                ->whereIn('status', ['PENDING', 'COUNTER_OFFERED', 'CONFIRMED'])
                ->update([
                    'status' => 'CANCELLED_BY_DRIVER',
                    'cancelled_at' => now(),
                ]);

            StandbyRequest::where('ride_id', $locked->id)
                ->whereIn('status', ['WAITING', 'OFFERED'])
                ->update([
                    'status' => 'CANCELLED',
                ]);

            return $locked->fresh();
        });
    }
}
