<?php

namespace App\Actions\Bookings;

use App\Contracts\RideSeatLockInterface;
use App\Contracts\SystemMessageWriterInterface;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HandleCounterOfferAction
{
    public function __construct(
        private readonly RideSeatLockInterface $seatLock,
        private readonly SystemMessageWriterInterface $systemMessageWriter,
    ) {}

    public function __invoke(Booking $booking, User $passenger, string $action, ?float $offeredPrice = null): Booking
    {
        return DB::transaction(function () use ($booking, $passenger, $action, $offeredPrice) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($lockedBooking->status !== 'COUNTER_OFFERED') {
                throw new InvalidStateTransitionException('This booking does not have an active counter offer.');
            }

            $decision = strtoupper($action);

            if ($decision === 'ACCEPT') {
                $ride = $this->seatLock->lockForUpdate($lockedBooking->ride_id);
                $this->seatLock->decrementSeats($ride, $lockedBooking->seats_booked);

                $agreedPrice = $lockedBooking->counter_offer_price ?? $ride->price_per_seat;

                $lockedBooking->update([
                    'status' => 'CONFIRMED',
                    'agreed_price' => $agreedPrice,
                    'pickup_stage' => 'EN_ROUTE',
                ]);

                $this->systemMessageWriter->postBookingEvent(
                    $ride,
                    $passenger,
                    "Counter offer accepted ({$agreedPrice} EGP/seat). Your seat is confirmed!"
                );

                return $lockedBooking->fresh(['ride.driver', 'ride.vehicle', 'passenger']);
            }

            if ($decision === 'REVISE') {
                if ($offeredPrice === null || $offeredPrice <= 0) {
                    throw new InvalidStateTransitionException('Revised offer price must be greater than 0.');
                }

                $lockedBooking->update([
                    'status' => 'PENDING',
                    'offered_price' => $offeredPrice,
                    'counter_offer_price' => null,
                ]);

                return $lockedBooking->fresh(['ride.driver', 'ride.vehicle', 'passenger']);
            }

            if ($decision === 'CANCEL') {
                $lockedBooking->update([
                    'status' => 'CANCELLED_BY_PASSENGER',
                    'cancelled_at' => now(),
                ]);

                return $lockedBooking->fresh(['ride.driver', 'ride.vehicle', 'passenger']);
            }

            throw new InvalidStateTransitionException("Unsupported counter-offer action: {$action}");
        });
    }
}
