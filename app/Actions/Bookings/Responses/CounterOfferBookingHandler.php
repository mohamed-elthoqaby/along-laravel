<?php

namespace App\Actions\Bookings\Responses;

use App\Contracts\BookingResponseHandlerInterface;
use App\DTOs\RespondBookingData;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Booking;

class CounterOfferBookingHandler implements BookingResponseHandlerInterface
{
    public function supports(string $decision): bool
    {
        return strtoupper($decision) === 'COUNTER_OFFER';
    }

    public function handle(Booking $booking, RespondBookingData $data): Booking
    {
        if ($data->counterOfferPrice === null || $data->counterOfferPrice <= 0) {
            throw new InvalidStateTransitionException('Counter offer price must be greater than 0.');
        }

        $booking->update([
            'status' => 'COUNTER_OFFERED',
            'counter_offer_price' => $data->counterOfferPrice,
        ]);

        return $booking->fresh(['ride.driver', 'ride.vehicle', 'passenger']);
    }
}
