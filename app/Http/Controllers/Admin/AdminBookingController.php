<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Bookings\CancelBookingAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\StandbyRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminBookingController extends Controller
{
    public function index(): Response
    {
        $bookings = Booking::with([
            'ride.driver:id,full_name',
            'ride.vehicle',
            'passenger:id,full_name,phone,kyc_status,average_rating',
        ])->latest()->get();

        $standby = StandbyRequest::with([
            'ride.driver:id,full_name',
            'passenger:id,full_name,phone',
        ])->latest()->get()->map(fn ($s) => [
            'id' => (string) $s->id,
            'rideId' => (string) $s->ride_id,
            'seatsRequested' => (int) $s->seats_requested,
            'status' => $s->status,
            'createdAt' => $s->created_at?->toIso8601String(),
            'passenger' => $s->passenger ? [
                'id' => (string) $s->passenger->id,
                'name' => $s->passenger->full_name,
                'phone' => $s->passenger->phone,
            ] : null,
            'ride' => $s->ride ? [
                'id' => (string) $s->ride->id,
                'originName' => $s->ride->origin_name,
                'destName' => $s->ride->destination_name,
                'driverName' => $s->ride->driver?->full_name,
            ] : null,
        ])->values()->all();

        return Inertia::render('Admin/Bookings', [
            'bookings' => BookingResource::collection($bookings)->resolve(),
            'standby' => $standby,
            'adminBadges' => [
                'pendingKyc' => User::where('kyc_status', 'PENDING')->count(),
            ],
        ]);
    }

    public function cancel(
        Request $request,
        Booking $booking,
        CancelBookingAction $cancelBooking
    ): JsonResponse {
        $result = $cancelBooking($booking, $request->user());

        return response()->json([
            'booking' => (new BookingResource($result['booking']))->resolve(),
            'promotedStandby' => $result['promotedStandby'],
        ]);
    }
}
