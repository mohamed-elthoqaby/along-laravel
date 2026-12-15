<?php

namespace App\Actions\Bookings;

use App\Actions\Bookings\Responses\BookingResponseResolver;
use App\DTOs\RespondBookingData;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class RespondToBookingAction
{
    public function __construct(
        private readonly BookingResponseResolver $resolver,
    ) {}

    public function __invoke(Booking $booking, RespondBookingData $data): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedBooking->status, ['PENDING', 'COUNTER_OFFERED'], true)) {
                throw new InvalidStateTransitionException('This booking can no longer be responded to.');
            }

            $handler = $this->resolver->resolve($data->decision);

            return $handler->handle($lockedBooking, $data);
        });
    }
}
