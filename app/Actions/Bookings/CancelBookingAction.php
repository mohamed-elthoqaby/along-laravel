<?php

namespace App\Actions\Bookings;

use App\Contracts\RideSeatLockInterface;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Booking;
use App\Models\StandbyRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelBookingAction
{
    public function __construct(
        private readonly RideSeatLockInterface $seatLock,
        private readonly PromoteNextStandbyAction $promoteNextStandby,
    ) {}

    /**
     * @return array{booking: Booking, promotedStandby: ?StandbyRequest}
     */
    public function __invoke(Booking $booking, User $actor): array
    {
        return DB::transaction(function () use ($booking, $actor) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $ride = $this->seatLock->lockForUpdate($lockedBooking->ride_id);

            if (! in_array($lockedBooking->status, ['PENDING', 'COUNTER_OFFERED', 'CONFIRMED'], true)) {
                throw new InvalidStateTransitionException('Booking is already finalized or cancelled.');
            }

            $wasConfirmed = $lockedBooking->status === 'CONFIRMED';
            $isPassenger = $lockedBooking->passenger_id === $actor->id;

            $lockedBooking->update([
                'status' => $isPassenger ? 'CANCELLED_BY_PASSENGER' : 'CANCELLED_BY_DRIVER',
                'cancelled_at' => now(),
            ]);

            $promotedStandby = null;

            if ($wasConfirmed && $ride->status === 'OPEN') {
                $ride = $this->seatLock->restoreSeats($ride, $lockedBooking->seats_booked);
                $promotedStandby = ($this->promoteNextStandby)($ride);
            }

            return [
                'booking' => $lockedBooking->fresh(['ride.driver', 'ride.vehicle', 'passenger']),
                'promotedStandby' => $promotedStandby,
            ];
        });
    }
}
