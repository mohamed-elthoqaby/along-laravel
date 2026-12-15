<?php

namespace App\Actions\Bookings\Responses;

use App\Contracts\BookingResponseHandlerInterface;
use App\Contracts\RideSeatLockInterface;
use App\Contracts\SystemMessageWriterInterface;
use App\DTOs\RespondBookingData;
use App\Models\Booking;

class AcceptBookingHandler implements BookingResponseHandlerInterface
{
    public function __construct(
        private readonly RideSeatLockInterface $seatLock,
        private readonly SystemMessageWriterInterface $systemMessageWriter,
    ) {}

    public function supports(string $decision): bool
    {
        return strtoupper($decision) === 'ACCEPT';
    }

    public function handle(Booking $booking, RespondBookingData $data): Booking
    {
        $ride = $this->seatLock->lockForUpdate($booking->ride_id);
        $this->seatLock->decrementSeats($ride, $booking->seats_booked);

        $agreedPrice = $booking->offered_price ?? $ride->price_per_seat;

        $booking->update([
            'status' => 'CONFIRMED',
            'agreed_price' => $agreedPrice,
            'pickup_stage' => 'EN_ROUTE',
        ]);

        $this->systemMessageWriter->postBookingEvent(
            $ride,
            $booking->passenger,
            "Driver accepted your offer ({$agreedPrice} EGP/seat)."
        );

        return $booking->fresh(['ride.driver', 'ride.vehicle', 'passenger']);
    }
}
