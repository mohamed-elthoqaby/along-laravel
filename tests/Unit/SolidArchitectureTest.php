<?php

namespace Tests\Unit;

use App\Actions\Bookings\Responses\BookingResponseResolver;
use App\Actions\Rides\FindNearbyRidesAction;
use App\Contracts\BookingResponseHandlerInterface;
use App\Contracts\LuggageFitEvaluatorInterface;
use App\Contracts\RideSeatLockInterface;
use App\Contracts\SpatialSearchStrategyInterface;
use App\Contracts\StandbyPromoterInterface;
use App\Contracts\SystemMessageWriterInterface;
use App\Contracts\UnreadMessageCounterInterface;
use App\DTOs\LuggageCheckResult;
use App\DTOs\RespondBookingData;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Booking;
use App\Models\Ride;
use Illuminate\Support\Collection;
use Tests\TestCase;

class SolidArchitectureTest extends TestCase
{
    public function test_spatial_search_strategy_can_be_swapped_without_modifying_action(): void
    {
        $fakeRide = new Ride(['origin_name' => 'Custom PostGIS Ride', 'price_per_seat' => 50]);

        $customStrategy = new class($fakeRide) implements SpatialSearchStrategyInterface
        {
            public function __construct(private readonly Ride $ride) {}

            public function findNearby(float $lat, float $lng, float $radiusKm, array $filters = []): Collection
            {
                return collect([$this->ride]);
            }
        };

        $action = new FindNearbyRidesAction($customStrategy);
        $results = $action(['lat' => 30.0444, 'lng' => 31.2357, 'radiusKm' => 25]);

        $this->assertCount(1, $results);
        $this->assertSame('Custom PostGIS Ride', $results->first()->origin_name);
    }

    public function test_luggage_fit_evaluator_adheres_to_typed_dto_contract(): void
    {
        $customEvaluator = new class implements LuggageFitEvaluatorInterface
        {
            public function evaluate(Ride $ride, string $luggageSize, int $seatsRequested = 1): LuggageCheckResult
            {
                return new LuggageCheckResult(
                    status: 'TIGHT_FIT',
                    tier: 'TIGHT',
                    usedUnits: 3,
                    requestedUnits: 2,
                    totalUnits: 5,
                    maxUnits: 5,
                    utilizationPct: 100,
                    message: 'Custom roof-rack evaluator: tight fit.',
                );
            }

            public function usedUnitsForRide(Ride $ride): int
            {
                return 3;
            }
        };

        $result = $customEvaluator->evaluate(new Ride, 'MEDIUM', 1);

        $this->assertInstanceOf(LuggageCheckResult::class, $result);
        $this->assertFalse($result->exceedsCapacity());
        $this->assertSame(100, $result->utilizationPct);
        $this->assertSame('TIGHT', $result->tier);
    }

    public function test_booking_response_resolver_is_open_for_extension(): void
    {
        $customHandler = new class implements BookingResponseHandlerInterface
        {
            public function supports(string $decision): bool
            {
                return strtoupper($decision) === 'HOLD_FOR_5_MIN';
            }

            public function handle(Booking $booking, RespondBookingData $data): Booking
            {
                $booking->status = 'HELD';

                return $booking;
            }
        };

        $resolver = new BookingResponseResolver([$customHandler]);
        $handler = $resolver->resolve('HOLD_FOR_5_MIN');
        $updated = $handler->handle(new Booking(['status' => 'PENDING']), new RespondBookingData('HOLD_FOR_5_MIN'));

        $this->assertSame('HELD', $updated->status);

        $this->expectException(InvalidStateTransitionException::class);
        $resolver->resolve('UNKNOWN_DECISION');
    }

    public function test_all_segregated_contracts_are_bound_in_service_provider(): void
    {
        $this->assertInstanceOf(SpatialSearchStrategyInterface::class, app(SpatialSearchStrategyInterface::class));
        $this->assertInstanceOf(LuggageFitEvaluatorInterface::class, app(LuggageFitEvaluatorInterface::class));
        $this->assertInstanceOf(RideSeatLockInterface::class, app(RideSeatLockInterface::class));
        $this->assertInstanceOf(StandbyPromoterInterface::class, app(StandbyPromoterInterface::class));
        $this->assertInstanceOf(UnreadMessageCounterInterface::class, app(UnreadMessageCounterInterface::class));
        $this->assertInstanceOf(SystemMessageWriterInterface::class, app(SystemMessageWriterInterface::class));
        $this->assertInstanceOf(BookingResponseResolver::class, app(BookingResponseResolver::class));
    }
}
