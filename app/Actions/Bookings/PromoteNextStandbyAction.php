<?php

namespace App\Actions\Bookings;

use App\Contracts\StandbyPromoterInterface;
use App\Models\Ride;
use App\Models\StandbyRequest;

class PromoteNextStandbyAction
{
    public function __construct(
        private readonly StandbyPromoterInterface $standbyPromoter,
    ) {}

    public function __invoke(Ride $ride): ?StandbyRequest
    {
        return $this->standbyPromoter->promoteNextWaiting($ride);
    }
}
