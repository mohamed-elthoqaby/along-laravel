<?php

namespace App\Actions\Bookings\Responses;

use App\Contracts\BookingResponseHandlerInterface;
use App\DTOs\RespondBookingData;
use App\Models\Booking;

class RejectBookingHandler implements BookingResponseHandlerInterface
{
    public function supports(string $decision): bool
    {
        return strtoupper($decision) === 'REJECT';
    }

    public function handle(Booking $booking, RespondBookingData $data): Booking
    {
        $booking->update([
            'status' => 'REJECTED',
        ]);

        return $booking->fresh(['ride.driver', 'ride.vehicle', 'passenger']);
    }
}
