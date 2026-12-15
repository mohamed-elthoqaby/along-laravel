<?php

namespace App\Contracts;

use App\Models\Ride;
use App\Models\User;

interface SystemMessageWriterInterface
{
    public function postBookingEvent(Ride $ride, User $passenger, string $message): void;
}
