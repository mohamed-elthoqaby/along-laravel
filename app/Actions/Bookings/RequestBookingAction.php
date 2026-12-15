<?php

namespace App\Actions\Bookings;

use App\Contracts\LuggageFitEvaluatorInterface;
use App\Contracts\RideSeatLockInterface;
use App\Contracts\SystemMessageWriterInterface;
use App\Exceptions\InsufficientSeatsException;
use App\Exceptions\InvalidStateTransitionException;
use App\Exceptions\TrunkCapacityExceededException;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RequestBookingAction
{
    public function __construct(
        private readonly RideSeatLockInterface $seatLock,
        private readonly LuggageFitEvaluatorInterface $luggageEvaluator,
        private readonly SystemMessageWriterInterface $systemMessageWriter,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(User $passenger, array $data): Booking
    {
        return DB::transaction(function () use ($passenger, $data) {
            $ride = $this->seatLock->lockForUpdate($data['ride_id']);

            if ($ride->status !== 'OPEN') {
                throw new InvalidStateTransitionException('Ride is not open for booking');
            }

            if ($ride->driver_id === $passenger->id) {
                throw new InvalidStateTransitionException('Drivers cannot book their own rides');
            }

            $seats = (int) ($data['seats_booked'] ?? 1);
            if ($seats < 1 || $ride->available_seats < $seats) {
                throw new InsufficientSeatsException('Not enough available seats');
            }

            $luggageSize = strtoupper((string) ($data['luggage_size'] ?? 'NONE'));
            $fit = $this->luggageEvaluator->evaluate($ride, $luggageSize, $seats);

            if ($fit->exceedsCapacity()) {
                throw new TrunkCapacityExceededException($fit->message);
            }

            $offeredPrice = isset($data['offered_price']) && is_numeric($data['offered_price'])
                ? (float) $data['offered_price']
                : (float) $ride->price_per_seat;

            $isCustomOffer = abs($offeredPrice - (float) $ride->price_per_seat) > 0.01;
            $shouldInstantConfirm = $ride->instant_booking && ! $isCustomOffer;

            $booking = Booking::create([
                'ride_id' => $ride->id,
                'passenger_id' => $passenger->id,
                'seats_booked' => $seats,
                'luggage_size' => $luggageSize,
                'status' => $shouldInstantConfirm ? 'CONFIRMED' : 'PENDING',
                'offered_price' => $offeredPrice,
                'agreed_price' => $shouldInstantConfirm ? (float) $ride->price_per_seat : null,
                'pickup_name' => $data['pickup_name'] ?? $ride->origin_name,
                'pickup_lat' => isset($data['pickup_lat']) ? (float) $data['pickup_lat'] : $ride->origin_lat,
                'pickup_lng' => isset($data['pickup_lng']) ? (float) $data['pickup_lng'] : $ride->origin_lng,
                'pickup_stage' => $shouldInstantConfirm ? 'EN_ROUTE' : 'WAITING',
            ]);

            if ($shouldInstantConfirm) {
                $this->seatLock->decrementSeats($ride, $seats);
                $this->systemMessageWriter->postBookingEvent(
                    $ride,
                    $passenger,
                    'Instant booking confirmed! Coordinate your pickup here.'
                );
            }

            return $booking->load(['ride.driver', 'ride.vehicle', 'passenger']);
        });
    }
}
