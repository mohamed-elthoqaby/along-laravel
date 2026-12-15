<?php

namespace App\Contracts;

use App\DTOs\RespondBookingData;
use App\Models\Booking;

interface BookingResponseHandlerInterface
{
    public function supports(string $decision): bool;

    public function handle(Booking $booking, RespondBookingData $data): Booking;
}
