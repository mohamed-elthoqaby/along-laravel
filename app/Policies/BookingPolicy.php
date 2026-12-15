<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->passenger_id === $user->id
            || $booking->ride?->driver_id === $user->id
            || $user->role === 'ADMIN';
    }

    public function respond(User $user, Booking $booking): bool
    {
        return $booking->ride?->driver_id === $user->id;
    }

    public function counterRespond(User $user, Booking $booking): bool
    {
        return $booking->passenger_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->passenger_id === $user->id
            || $booking->ride?->driver_id === $user->id
            || $user->role === 'ADMIN';
    }
}
