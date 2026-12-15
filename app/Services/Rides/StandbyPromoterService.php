<?php

namespace App\Services\Rides;

use App\Contracts\StandbyPromoterInterface;
use App\Models\Ride;
use App\Models\StandbyRequest;

class StandbyPromoterService implements StandbyPromoterInterface
{
    public function promoteNextWaiting(Ride $ride): ?StandbyRequest
    {
        if ($ride->status !== 'OPEN' || $ride->available_seats < 1) {
            return null;
        }

        $standby = StandbyRequest::where('ride_id', $ride->id)
            ->where('status', 'WAITING')
            ->where('seats_requested', '<=', $ride->available_seats)
            ->orderBy('created_at')
            ->lockForUpdate()
            ->first();

        if (! $standby) {
            return null;
        }

        $standby->update(['status' => 'OFFERED']);

        return $standby->fresh();
    }
}
