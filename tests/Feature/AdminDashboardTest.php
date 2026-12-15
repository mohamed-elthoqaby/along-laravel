<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Ride;
use App\Models\StandbyRequest;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'full_name' => 'Test Member',
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('secret123'),
            'phone' => '+201012341234',
            'role' => 'PASSENGER',
            'kyc_status' => 'PENDING',
            'is_banned' => false,
        ], $overrides));
    }

    private function makeVehicle(User $owner): Vehicle
    {
        return Vehicle::create([
            'owner_id' => $owner->id,
            'make' => 'Hyundai',
            'model' => 'Elantra',
            'year' => 2023,
            'color' => 'Silver',
            'plate_number' => 'أ ب ج 1234',
            'max_seats' => 4,
            'trunk_capacity_units' => 6,
        ]);
    }

    private function makeRide(User $driver, Vehicle $vehicle, array $overrides = []): Ride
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
            'available_seats' => 1,
            'price_per_seat' => 90,
            'instant_booking' => true,
            'amenities' => ['AC'],
            'status' => 'OPEN',
        ], $overrides));
    }

    public function test_seeded_admin_can_login_with_exact_credentials_and_access_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/auth/login', [
            'email' => 'admin@along.com',
            'password' => '112233@along',
        ])->assertOk()->assertJsonPath('user.role', 'ADMIN');

        $this->get('/admin')->assertOk();
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/rides')->assertOk();
        $this->get('/admin/bookings')->assertOk();
        $this->get('/admin/vehicles')->assertOk();
        $this->get('/admin/reviews')->assertOk();
    }

    public function test_guests_and_non_admins_are_blocked_from_admin_routes(): void
    {
        $passenger = $this->makeUser(['role' => 'PASSENGER']);
        $target = $this->makeUser();

        // Guest redirected from Inertia page & 401 on JSON
        $this->get('/admin')->assertRedirect('/login');
        $this->patchJson("/admin/users/{$target->id}/kyc", ['kyc_status' => 'VERIFIED'])->assertStatus(401);

        // Non-admin gets 403
        $this->actingAs($passenger)->get('/admin')->assertStatus(403);
        $this->actingAs($passenger)
            ->patchJson("/admin/users/{$target->id}/kyc", ['kyc_status' => 'VERIFIED'])
            ->assertStatus(403);
    }

    public function test_admin_can_approve_reject_kyc_and_cannot_ban_or_demote_self(): void
    {
        $admin = $this->makeUser(['role' => 'ADMIN', 'kyc_status' => 'VERIFIED']);
        $user = $this->makeUser(['kyc_status' => 'PENDING']);

        // Approve & Reject KYC
        $this->actingAs($admin)
            ->patchJson("/admin/users/{$user->id}/kyc", ['kycStatus' => 'VERIFIED'])
            ->assertOk()
            ->assertJsonPath('user.kycStatus', 'VERIFIED');

        $this->actingAs($admin)
            ->patchJson("/admin/users/{$user->id}/kyc", ['kycStatus' => 'UNVERIFIED'])
            ->assertOk()
            ->assertJsonPath('user.kycStatus', 'UNVERIFIED');

        // Cannot ban self -> 422
        $this->actingAs($admin)
            ->patchJson("/admin/users/{$admin->id}/ban", ['isBanned' => true])
            ->assertStatus(422);

        // Cannot demote self -> 422
        $this->actingAs($admin)
            ->patchJson("/admin/users/{$admin->id}/role", ['role' => 'PASSENGER'])
            ->assertStatus(422);
    }

    public function test_banning_driver_cascade_cancels_active_rides(): void
    {
        $admin = $this->makeUser(['role' => 'ADMIN']);
        $driver = $this->makeUser(['role' => 'DRIVER']);
        $vehicle = $this->makeVehicle($driver);
        $ride = $this->makeRide($driver, $vehicle);
        $passenger = $this->makeUser();

        $booking = Booking::create([
            'ride_id' => $ride->id,
            'passenger_id' => $passenger->id,
            'seats_booked' => 1,
            'luggage_size' => 'NONE',
            'status' => 'CONFIRMED',
            'pickup_stage' => 'EN_ROUTE',
        ]);

        $this->actingAs($admin)
            ->patchJson("/admin/users/{$driver->id}/ban", ['isBanned' => true])
            ->assertOk()
            ->assertJsonPath('user.isBanned', true);

        $this->assertEquals('CANCELLED', $ride->fresh()->status);
        $this->assertEquals('CANCELLED_BY_DRIVER', $booking->fresh()->status);
    }

    public function test_force_cancel_ride_and_force_cancel_booking_restore_seats_and_promote_standby(): void
    {
        $admin = $this->makeUser(['role' => 'ADMIN']);
        $driver = $this->makeUser(['role' => 'DRIVER']);
        $vehicle = $this->makeVehicle($driver);
        $ride1 = $this->makeRide($driver, $vehicle, ['total_seats' => 1, 'available_seats' => 0]);
        $p1 = $this->makeUser();
        $pStandby = $this->makeUser();

        $booking = Booking::create([
            'ride_id' => $ride1->id,
            'passenger_id' => $p1->id,
            'seats_booked' => 1,
            'luggage_size' => 'NONE',
            'status' => 'CONFIRMED',
            'pickup_stage' => 'EN_ROUTE',
        ]);
        $standby = StandbyRequest::create([
            'ride_id' => $ride1->id,
            'passenger_id' => $pStandby->id,
            'seats_requested' => 1,
            'status' => 'WAITING',
        ]);

        // Force-cancel booking -> restores seat & promotes standby
        $this->actingAs($admin)
            ->postJson("/admin/bookings/{$booking->id}/cancel")
            ->assertOk()
            ->assertJsonPath('promotedStandby.status', 'OFFERED');

        $this->assertEquals(1, $ride1->fresh()->available_seats);
        $this->assertEquals('OFFERED', $standby->fresh()->status);

        // Force-cancel ride -> cascades to standby
        $this->actingAs($admin)
            ->postJson("/admin/rides/{$ride1->id}/cancel")
            ->assertOk()
            ->assertJsonPath('ride.status', 'CANCELLED');

        $this->assertEquals('CANCELLED', $standby->fresh()->status);
    }

    public function test_deleting_vehicle_reengages_publish_vehicle_gate_and_deleting_review_recalculates_rating(): void
    {
        $admin = $this->makeUser(['role' => 'ADMIN']);
        $driver = $this->makeUser(['role' => 'DRIVER']);
        $vehicle = $this->makeVehicle($driver);
        $ride = $this->makeRide($driver, $vehicle);
        $p1 = $this->makeUser();
        $p2 = $this->makeUser();

        // Create two reviews: 5 and 1 (avg = 3.0)
        Review::create([
            'ride_id' => $ride->id,
            'reviewer_id' => $p1->id,
            'reviewee_id' => $driver->id,
            'rating' => 5,
            'comment' => 'Great!',
        ]);
        $badReview = Review::create([
            'ride_id' => $ride->id,
            'reviewer_id' => $p2->id,
            'reviewee_id' => $driver->id,
            'rating' => 1,
            'comment' => 'Spam review',
        ]);
        $driver->update(['average_rating' => 3.0]);

        // Delete abusive review -> recalculates average_rating to 5.0
        $this->actingAs($admin)
            ->deleteJson("/admin/reviews/{$badReview->id}")
            ->assertOk()
            ->assertJsonPath('newAverageRating', 5);

        $this->assertEquals(5.0, $driver->fresh()->average_rating);

        // Delete vehicle -> owner blocked from publishing (VehicleRequiredException -> 422)
        $this->actingAs($admin)
            ->deleteJson("/admin/vehicles/{$vehicle->id}")
            ->assertOk();

        $this->actingAs($driver)
            ->postJson('/rides', [
                'vehicle_id' => $vehicle->id,
                'origin_name' => 'Zagazig',
                'origin_lat' => 30.58,
                'origin_lng' => 31.50,
                'destination_name' => 'Cairo',
                'destination_lat' => 30.04,
                'destination_lng' => 31.23,
                'departure_time' => now()->addHours(4)->toIso8601String(),
                'total_seats' => 2,
                'price_per_seat' => 80,
                'instant_booking' => true,
            ])
            ->assertStatus(422);
    }
}
