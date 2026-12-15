<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\Ride;
use App\Models\StandbyRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AlongPlatformTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'full_name' => 'Test User',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('secret123'),
            'phone' => '+201011112222',
            'role' => 'PASSENGER',
            'kyc_status' => 'VERIFIED',
            'is_banned' => false,
        ], $overrides));
    }

    private function createVehicleFor(User $owner, array $overrides = []): Vehicle
    {
        return Vehicle::create(array_merge([
            'owner_id' => $owner->id,
            'make' => 'Hyundai',
            'model' => 'Elantra',
            'year' => 2023,
            'color' => 'Silver',
            'plate_number' => 'ABC 1234',
            'max_seats' => 4,
            'trunk_capacity_units' => 4,
        ], $overrides));
    }

    private function createRideFor(User $driver, Vehicle $vehicle, array $overrides = []): Ride
    {
        return Ride::create(array_merge([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_name' => 'Zagazig University Gate',
            'origin_lat' => 30.5877,
            'origin_lng' => 31.5020,
            'destination_name' => 'Cairo - Ramses Square',
            'destination_lat' => 30.0626,
            'destination_lng' => 31.2467,
            'departure_time' => now()->addHours(4),
            'total_seats' => 2,
            'available_seats' => 2,
            'price_per_seat' => 100,
            'instant_booking' => true,
            'amenities' => ['AC'],
            'status' => 'OPEN',
        ], $overrides));
    }

    public function test_auth_register_login_and_invalid_password_rejection(): void
    {
        $res = $this->postJson('/register', [
            'full_name' => 'Youssef Ali',
            'email' => 'youssef@along.eg',
            'password' => 'password123',
            'phone' => '+201055556666',
        ]);
        $res->assertCreated()->assertJsonPath('user.email', 'youssef@along.eg');

        $this->postJson('/logout')->assertOk();

        // Invalid password rejected
        $this->postJson('/login', [
            'email' => 'youssef@along.eg',
            'password' => 'wrong-pass',
        ])->assertStatus(401);

        // Valid login succeeds
        $this->postJson('/login', [
            'email' => 'youssef@along.eg',
            'password' => 'password123',
        ])->assertOk()->assertJsonPath('user.email', 'youssef@along.eg');
    }

    public function test_vehicle_gate_enforced_on_ride_publishing(): void
    {
        $user = $this->createUser();

        // Attempting to publish without owning a vehicle fails with 422
        $this->actingAs($user)
            ->postJson('/rides', [
                'vehicle_id' => 999,
                'origin_name' => 'Zagazig',
                'origin_lat' => 30.58,
                'origin_lng' => 31.50,
                'destination_name' => 'Cairo',
                'destination_lat' => 30.04,
                'destination_lng' => 31.23,
                'departure_time' => now()->addHours(3)->toIso8601String(),
                'total_seats' => 3,
                'price_per_seat' => 80,
                'instant_booking' => false,
            ])
            ->assertStatus(422);

        // Register vehicle then publish succeeds honoring instant_booking = false
        $vehRes = $this->actingAs($user)->postJson('/vehicles', [
            'make' => 'Toyota',
            'model' => 'Corolla',
            'color' => 'White',
            'plate_number' => 'س ج أ 7777',
            'max_seats' => 4,
            'trunk_capacity_units' => 6,
        ])->assertCreated();

        $rideRes = $this->actingAs($user)->postJson('/rides', [
            'vehicle_id' => $vehRes->json('vehicle.id'),
            'origin_name' => 'Zagazig',
            'origin_lat' => 30.58,
            'origin_lng' => 31.50,
            'destination_name' => 'Cairo',
            'destination_lat' => 30.04,
            'destination_lng' => 31.23,
            'departure_time' => now()->addHours(3)->toIso8601String(),
            'total_seats' => 3,
            'price_per_seat' => 80,
            'instant_booking' => false,
        ]);

        $rideRes->assertCreated()->assertJsonPath('ride.instant_booking', false);
    }

    public function test_atomic_seat_locking_and_409_conflict_when_zero_seats_remain(): void
    {
        $driver = $this->createUser(['role' => 'DRIVER']);
        $vehicle = $this->createVehicleFor($driver);
        $ride = $this->createRideFor($driver, $vehicle, ['total_seats' => 1, 'available_seats' => 1]);

        $p1 = $this->createUser();
        $p2 = $this->createUser();

        $this->actingAs($p1)
            ->postJson('/bookings', [
                'ride_id' => $ride->id,
                'seats_booked' => 1,
                'offered_price' => 100,
            ])
            ->assertCreated()
            ->assertJsonPath('booking.status', 'CONFIRMED');

        $this->assertEquals(0, $ride->fresh()->available_seats);

        // Second passenger gets 409 conflict
        $this->actingAs($p2)
            ->postJson('/bookings', [
                'ride_id' => $ride->id,
                'seats_booked' => 1,
                'offered_price' => 100,
            ])
            ->assertStatus(409);
    }

    public function test_fare_negotiation_and_pickup_stage_transitions(): void
    {
        $driver = $this->createUser(['role' => 'DRIVER']);
        $vehicle = $this->createVehicleFor($driver);
        $ride = $this->createRideFor($driver, $vehicle, ['price_per_seat' => 100, 'instant_booking' => true]);
        $passenger = $this->createUser();

        // Custom lower offer forces PENDING even on instant ride
        $bRes = $this->actingAs($passenger)
            ->postJson('/bookings', [
                'ride_id' => $ride->id,
                'seats_booked' => 1,
                'offered_price' => 80,
            ])
            ->assertCreated()
            ->assertJsonPath('booking.status', 'PENDING');

        $bookingId = $bRes->json('booking.id');

        // Driver counters with 90
        $this->actingAs($driver)
            ->patchJson("/bookings/{$bookingId}/respond", [
                'action' => 'COUNTER_OFFER',
                'counter_offer_price' => 90,
            ])
            ->assertOk()
            ->assertJsonPath('booking.status', 'COUNTER_OFFERED')
            ->assertJsonPath('booking.counter_offer_price', 90);

        // Passenger accepts counter offer -> CONFIRMED with agreed_price = 90
        $this->actingAs($passenger)
            ->postJson("/bookings/{$bookingId}/counter-response", [
                'action' => 'ACCEPT',
            ])
            ->assertOk()
            ->assertJsonPath('booking.status', 'CONFIRMED')
            ->assertJsonPath('booking.agreed_price', 90)
            ->assertJsonPath('booking.pickup_stage', 'EN_ROUTE');

        // Pickup stage transitions: EN_ROUTE -> ARRIVED -> PASSENGER_COMING -> BOARDED
        $this->actingAs($driver)
            ->patchJson("/bookings/{$bookingId}/pickup-stage", ['stage' => 'ARRIVED'])
            ->assertOk()
            ->assertJsonPath('booking.pickup_stage', 'ARRIVED');

        $this->actingAs($passenger)
            ->patchJson("/bookings/{$bookingId}/pickup-stage", ['stage' => 'PASSENGER_COMING'])
            ->assertOk()
            ->assertJsonPath('booking.pickup_stage', 'PASSENGER_COMING');

        $this->actingAs($driver)
            ->patchJson("/bookings/{$bookingId}/pickup-stage", ['stage' => 'BOARDED'])
            ->assertOk()
            ->assertJsonPath('booking.pickup_stage', 'BOARDED');
    }

    public function test_cancellation_seat_restoration_standby_promotion_and_driver_removal(): void
    {
        $driver = $this->createUser(['role' => 'DRIVER']);
        $vehicle = $this->createVehicleFor($driver);
        $ride = $this->createRideFor($driver, $vehicle, ['total_seats' => 1, 'available_seats' => 1, 'instant_booking' => false]);

        $pPending = $this->createUser();
        $pConfirmed = $this->createUser();
        $pStandby = $this->createUser();

        // PENDING booking cancelled should NOT increment available_seats
        $pendingBooking = $this->actingAs($pPending)
            ->postJson('/bookings', ['ride_id' => $ride->id, 'seats_booked' => 1])
            ->assertCreated()
            ->json('booking.id');

        $this->actingAs($pPending)->postJson("/bookings/{$pendingBooking}/cancel")->assertOk();
        $this->assertEquals(1, $ride->fresh()->available_seats);

        // CONFIRMED booking + Standby waiting
        $confirmedBookingId = $this->actingAs($pConfirmed)
            ->postJson('/bookings', ['ride_id' => $ride->id, 'seats_booked' => 1])
            ->json('booking.id');
        $this->actingAs($driver)->patchJson("/bookings/{$confirmedBookingId}/respond", ['action' => 'ACCEPT'])->assertOk();
        $this->assertEquals(0, $ride->fresh()->available_seats);

        $standby = StandbyRequest::create([
            'ride_id' => $ride->id,
            'passenger_id' => $pStandby->id,
            'seats_requested' => 1,
            'status' => 'WAITING',
        ]);

        // Driver removes confirmed passenger -> restores seat + promotes standby to OFFERED
        $this->actingAs($driver)
            ->postJson("/bookings/{$confirmedBookingId}/cancel")
            ->assertOk()
            ->assertJsonPath('booking.status', 'CANCELLED_BY_DRIVER')
            ->assertJsonPath('promotedStandby.id', $standby->id)
            ->assertJsonPath('promotedStandby.status', 'OFFERED');

        $this->assertEquals(1, $ride->fresh()->available_seats);
        $this->assertEquals('OFFERED', $standby->fresh()->status);
    }

    public function test_cascade_ride_cancellation_leaves_zero_ghost_rides(): void
    {
        $driver = $this->createUser(['role' => 'DRIVER']);
        $vehicle = $this->createVehicleFor($driver);
        $ride = $this->createRideFor($driver, $vehicle, ['driver_lat' => 30.58, 'driver_lng' => 31.50]);
        $passenger = $this->createUser();

        $booking = Booking::create([
            'ride_id' => $ride->id,
            'passenger_id' => $passenger->id,
            'seats_booked' => 1,
            'luggage_size' => 'NONE',
            'status' => 'CONFIRMED',
            'pickup_stage' => 'EN_ROUTE',
        ]);
        $standby = StandbyRequest::create([
            'ride_id' => $ride->id,
            'passenger_id' => $passenger->id,
            'seats_requested' => 1,
            'status' => 'WAITING',
        ]);

        $this->actingAs($driver)->postJson("/rides/{$ride->id}/cancel")->assertOk();

        $ride->refresh();
        $this->assertEquals('CANCELLED', $ride->status);
        $this->assertNull($ride->driver_lat);
        $this->assertEquals('CANCELLED_BY_DRIVER', $booking->fresh()->status);
        $this->assertEquals('CANCELLED', $standby->fresh()->status);

        // Nearby search must return 0 ghost rides
        $this->getJson('/live/rides/nearby?lat=30.5877&lng=31.5020&radiusKm=50')
            ->assertOk()
            ->assertJsonCount(0, 'rides');
    }

    public function test_smart_luggage_capacity_validation_and_chat_unread_tracking(): void
    {
        $driver = $this->createUser(['role' => 'DRIVER']);
        $vehicle = $this->createVehicleFor($driver, ['trunk_capacity_units' => 2]);
        $ride = $this->createRideFor($driver, $vehicle);
        $passenger = $this->createUser();

        // LARGE (3 units) exceeds trunk_capacity_units (2) -> 422
        $this->actingAs($passenger)
            ->postJson('/bookings', [
                'ride_id' => $ride->id,
                'seats_booked' => 1,
                'luggage_size' => 'LARGE',
            ])
            ->assertStatus(422);

        // Chat unread count & read_at tracking
        $room = ChatRoom::create([
            'ride_id' => $ride->id,
            'driver_id' => $driver->id,
            'passenger_id' => $passenger->id,
        ]);

        $this->actingAs($driver)
            ->postJson("/chats/{$room->id}/messages", ['content' => 'On my way!'])
            ->assertCreated();

        $this->actingAs($passenger)
            ->getJson('/chats/unread-count')
            ->assertOk()
            ->assertJsonPath('unreadCount', 1);

        $this->actingAs($passenger)
            ->postJson("/chats/{$room->id}/read")
            ->assertOk()
            ->assertJsonPath('markedRead', 1);

        $this->actingAs($passenger)
            ->getJson('/chats/unread-count')
            ->assertOk()
            ->assertJsonPath('unreadCount', 0);

        $this->assertNotNull(ChatMessage::where('room_id', $room->id)->first()->read_at);
    }

    public function test_admin_middleware_and_moderation_endpoints(): void
    {
        $admin = $this->createUser(['role' => 'ADMIN']);
        $normalUser = $this->createUser(['role' => 'PASSENGER', 'kyc_status' => 'PENDING']);
        $driver = $this->createUser(['role' => 'DRIVER']);
        $vehicle = $this->createVehicleFor($driver);
        $ride = $this->createRideFor($driver, $vehicle);

        // Non-admin blocked with 403
        $this->actingAs($normalUser)
            ->patchJson("/admin/users/{$driver->id}", ['is_banned' => true])
            ->assertStatus(403);

        // Admin approves KYC and bans user
        $this->actingAs($admin)
            ->patchJson("/admin/users/{$normalUser->id}", [
                'kyc_status' => 'VERIFIED',
                'is_banned' => true,
            ])
            ->assertOk()
            ->assertJsonPath('user.kyc_status', 'VERIFIED')
            ->assertJsonPath('user.is_banned', true);

        // Admin deletes ride
        $this->actingAs($admin)
            ->deleteJson("/admin/rides/{$ride->id}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertDatabaseMissing('rides', ['id' => $ride->id]);
    }
}
