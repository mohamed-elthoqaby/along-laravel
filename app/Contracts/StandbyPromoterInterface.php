<?php

namespace App\Contracts;

use App\Models\Ride;
use App\Models\StandbyRequest;

interface StandbyPromoterInterface
{
    public function promoteNextWaiting(Ride $ride): ?StandbyRequest;
}
