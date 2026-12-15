<?php

namespace App\Actions\Bookings;

use App\Exceptions\InvalidStateTransitionException;
use App\Models\Booking;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TransitionPickupStageAction
{
    public function __invoke(Booking $booking, User $actor, string $stage): Booking
    {
        $stage = strtoupper($stage);
        $validStages = ['EN_ROUTE', 'ARRIVED', 'PASSENGER_COMING', 'BOARDED', 'COMPLETED'];

        if (! in_array($stage, $validStages, true)) {
            throw new InvalidStateTransitionException('Invalid pickup stage.');
        }

        if ($booking->status !== 'CONFIRMED') {
            throw new InvalidStateTransitionException('Pickup stage can only be updated for confirmed bookings.');
        }

        $isDriver = $booking->ride->driver_id === $actor->id;
        $isPassenger = $booking->passenger_id === $actor->id;

        if ($stage === 'PASSENGER_COMING' && ! $isPassenger) {
            throw new HttpException(403, 'Only the passenger can mark PASSENGER_COMING.');
        }

        if (in_array($stage, ['EN_ROUTE', 'ARRIVED', 'BOARDED', 'COMPLETED'], true) && ! $isDriver) {
            throw new HttpException(403, 'Only the driver can set this pickup stage.');
        }

        $payload = ['pickup_stage' => $stage];
        if ($stage === 'ARRIVED') {
            $payload['arrived_at'] = now();
        }
        if ($stage === 'PASSENGER_COMING') {
            $payload['passenger_coming_at'] = now();
        }

        $booking->update($payload);

        return $booking->fresh(['ride.driver', 'ride.vehicle', 'passenger']);
    }
}
