<?php

namespace Tests\Unit;

use App\Actions\Bookings\Responses\AcceptBookingHandler;
use App\Actions\Bookings\Responses\BookingResponseResolver;
use App\Actions\Bookings\Responses\CounterOfferBookingHandler;
use App\Actions\Bookings\Responses\RejectBookingHandler;
use App\Actions\Rides\FindNearbyRidesAction;
use App\Actions\Rides\PublishRideAction;
use App\Contracts\RideSeatLockInterface;
use App\Contracts\SpatialSearchStrategyInterface;
use App\Contracts\SystemMessageWriterInterface;
use App\Exceptions\InvalidStateTransitionException;
use App\Exceptions\VehicleRequiredException;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Luggage\StandardTrunkLuggageEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SvtUnitTest extends TestCase
{
    use RefreshDatabase;

    private function createRideWithTrunk(int $trunkCapacityUnits): Ride
    {
        $driver = User::create([
            'full_name' => 'SVT Driver',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('secret123'),
            'role' => 'DRIVER',
            'kyc_status' => 'VERIFIED',
        ]);

        $vehicle = Vehicle::create([
            'owner_id' => $driver->id,
            'make' => 'Hyundai',
            'model' => 'Elantra',
            'year' => 2023,
            'color' => 'Silver',
            'plate_number' => 'SVT 1001',
            'max_seats' => 4,
            'trunk_capacity_units' => $trunkCapacityUnits,
        ]);

        return Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_name' => 'Zagazig University Gate',
            'origin_lat' => 30.5877,
            'origin_lng' => 31.5020,
            'destination_name' => 'Cairo - Ramses Square',
            'destination_lat' => 30.0626,
            'destination_lng' => 31.2467,
            'departure_time' => now()->addHours(3),
            'total_seats' => 3,
            'available_seats' => 3,
            'price_per_seat' => 85,
            'instant_booking' => true,
            'amenities' => ['AC'],
            'status' => 'OPEN',
        ]);
    }

    /**
     * UT-01 (Positive): StandardTrunkLuggageEvaluator returns FITS within trunk capacity.
     */
    public function test_ut01_luggage_evaluator_returns_fits_within_trunk_capacity(): void
    {
        $ride = $this->createRideWithTrunk(6);
        $evaluator = new StandardTrunkLuggageEvaluator;

        $result = $evaluator->evaluate($ride, 'SMALL', 1);

        $this->assertSame('FITS', $result->tier);
        $this->assertSame('FITS_COMFORTABLY', $result->status);
        $this->assertFalse($result->exceedsCapacity());
        $this->assertSame(1, $result->requestedUnits);
        $this->assertSame(6, $result->maxUnits);
    }

    /**
     * UT-02 (Negative): StandardTrunkLuggageEvaluator returns EXCEEDS_CAPACITY when over limit.
     */
    public function test_ut02_luggage_evaluator_returns_exceeds_capacity_when_over_limit(): void
    {
        $ride = $this->createRideWithTrunk(2);
        $evaluator = new StandardTrunkLuggageEvaluator;

        // LARGE = 3 units > maxUnits = 2
        $result = $evaluator->evaluate($ride, 'LARGE', 1);

        $this->assertSame('EXCEEDS_CAPACITY', $result->tier);
        $this->assertSame('EXCEEDS_CAPACITY', $result->status);
        $this->assertTrue($result->exceedsCapacity());
        $this->assertSame(3, $result->totalUnits);
        $this->assertSame(2, $result->maxUnits);
    }

    /**
     * UT-03 (Positive): BookingResponseResolver routes valid driver decisions to matching strategies.
     */
    public function test_ut03_booking_response_resolver_routes_valid_decisions(): void
    {
        $accept = new AcceptBookingHandler(
            $this->createMock(RideSeatLockInterface::class),
            $this->createMock(SystemMessageWriterInterface::class),
        );
        $counter = new CounterOfferBookingHandler;
        $reject = new RejectBookingHandler;

        $resolver = new BookingResponseResolver([$accept, $counter, $reject]);

        $this->assertInstanceOf(AcceptBookingHandler::class, $resolver->resolve('ACCEPT'));
        $this->assertInstanceOf(CounterOfferBookingHandler::class, $resolver->resolve('COUNTER_OFFER'));
        $this->assertInstanceOf(RejectBookingHandler::class, $resolver->resolve('REJECT'));
    }

    /**
     * UT-04 (Negative): BookingResponseResolver rejects unsupported decision strings.
     */
    public function test_ut04_booking_response_resolver_rejects_invalid_decision(): void
    {
        $resolver = new BookingResponseResolver([
            new CounterOfferBookingHandler,
            new RejectBookingHandler,
        ]);

        $this->expectException(InvalidStateTransitionException::class);
        $resolver->resolve('INVALID_ACTION');
    }

    /**
     * UT-05 (Positive): FindNearbyRidesAction delegates cleanly to SpatialSearchStrategyInterface.
     */
    public function test_ut05_find_nearby_rides_action_delegates_to_spatial_strategy(): void
    {
        $expectedRide = new Ride([
            'origin_name' => 'New Cairo - 5th Settlement',
            'destination_name' => 'Smart Village - 6th of October',
            'price_per_seat' => 110,
        ]);

        $strategyMock = $this->createMock(SpatialSearchStrategyInterface::class);
        $strategyMock->expects($this->once())
            ->method('findNearby')
            ->with(30.0074, 31.4913, 25.0, $this->isArray())
            ->willReturn(collect([$expectedRide]));

        $action = new FindNearbyRidesAction($strategyMock);
        $results = $action([
            'lat' => 30.0074,
            'lng' => 31.4913,
            'radiusKm' => 25,
        ]);

        $this->assertCount(1, $results);
        $this->assertSame('New Cairo - 5th Settlement', $results->first()->origin_name);
    }

    /**
     * UT-06 (Negative): PublishRideAction blocks a user with 0 vehicles (Vehicle Gate).
     */
    public function test_ut06_publish_ride_action_blocks_user_without_vehicle(): void
    {
        $userWithoutVehicle = User::create([
            'full_name' => 'No Vehicle Passenger',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('secret123'),
            'role' => 'PASSENGER',
            'kyc_status' => 'VERIFIED',
        ]);

        $action = new PublishRideAction;

        $this->expectException(VehicleRequiredException::class);
        $action($userWithoutVehicle, [
            'vehicle_id' => 9999,
            'origin_name' => 'Zagazig',
            'origin_lat' => 30.5877,
            'origin_lng' => 31.5020,
            'destination_name' => 'Cairo',
            'destination_lat' => 30.0626,
            'destination_lng' => 31.2467,
            'departure_time' => now()->addHours(4)->toIso8601String(),
            'total_seats' => 2,
            'price_per_seat' => 90,
            'instant_booking' => false,
        ]);
    }
}
