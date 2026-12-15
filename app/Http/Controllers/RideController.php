<?php

namespace App\Http\Controllers;

use App\Actions\Rides\CancelRideCascadeAction;
use App\Actions\Rides\FindNearbyRidesAction;
use App\Actions\Rides\PublishRideAction;
use App\Actions\Rides\UpdateDriverLocationAction;
use App\Contracts\LuggageFitEvaluatorInterface;
use App\Contracts\RideSeatLockInterface;
use App\Http\Requests\StoreRideRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\RideResource;
use App\Models\Ride;
use App\Models\StandbyRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RideController extends Controller
{
    public function home(FindNearbyRidesAction $findNearby): Response
    {
        return Inertia::render('HomeMap', [
            'initialRides' => RideResource::collection($findNearby([]))->resolve(),
        ]);
    }

    public function nearby(Request $request, FindNearbyRidesAction $findNearby): JsonResponse
    {
        return response()->json([
            'rides' => RideResource::collection($findNearby($request->all()))->resolve(),
        ]);
    }

    public function show(Ride $ride, LuggageFitEvaluatorInterface $luggageEvaluator): JsonResponse
    {
        $ride->load([
            'driver:id,full_name,email,phone,kyc_status,average_rating,bio',
            'vehicle',
            'reviews.reviewer:id,full_name',
        ]);
        $ride->loadCount([
            'standbyRequests as standby_count' => fn ($q) => $q->whereIn('status', ['WAITING', 'OFFERED']),
        ]);

        return response()->json([
            'ride' => (new RideResource($ride))->resolve(),
            'usedLuggageUnits' => $luggageEvaluator->usedUnitsForRide($ride),
        ]);
    }

    public function myRides(Request $request): JsonResponse
    {
        $rides = $request->user()
            ->drivenRides()
            ->with([
                'vehicle',
                'bookings.passenger:id,full_name,phone,average_rating,kyc_status',
                'standbyRequests.passenger:id,full_name',
            ])
            ->latest('departure_time')
            ->get();

        return response()->json([
            'rides' => RideResource::collection($rides)->resolve(),
        ]);
    }

    public function store(StoreRideRequest $request, PublishRideAction $publishRide): JsonResponse
    {
        $ride = $publishRide($request->user(), $request->validated());

        return response()->json([
            'ride' => (new RideResource($ride->load(['driver', 'vehicle'])))->resolve(),
        ], 201);
    }

    public function luggageCheck(Request $request, Ride $ride, LuggageFitEvaluatorInterface $luggageEvaluator): JsonResponse
    {
        $size = strtoupper((string) ($request->input('luggageSize') ?? $request->query('size', 'NONE')));
        $seats = (int) ($request->input('seatsBooked') ?? $request->query('seats', 1));

        return response()->json([
            'fit' => $luggageEvaluator->evaluate($ride, $size, $seats)->toArray(),
        ]);
    }

    public function update(Request $request, Ride $ride, CancelRideCascadeAction $cancelRide): JsonResponse
    {
        Gate::authorize('manage', $ride);

        $status = strtoupper((string) $request->input('status', ''));
        if ($status === 'CANCELLED') {
            return response()->json(['ride' => (new RideResource($cancelRide($ride)))->resolve()]);
        }

        if ($status === 'COMPLETED') {
            $ride->update(['status' => 'COMPLETED']);
            $ride->bookings()->where('status', 'CONFIRMED')->update(['pickup_stage' => 'COMPLETED']);

            return response()->json(['ride' => (new RideResource($ride->fresh()))->resolve()]);
        }

        if ($request->has('liveLocationSharingEnabled') || $request->has('live_location_sharing_enabled')) {
            $enabled = (bool) ($request->input('liveLocationSharingEnabled') ?? $request->input('live_location_sharing_enabled'));
            $ride->update(['live_location_sharing_enabled' => $enabled]);
        }

        return response()->json(['ride' => (new RideResource($ride->fresh()))->resolve()]);
    }

    public function standbyStore(Request $request): JsonResponse
    {
        $rideId = $request->input('rideId') ?? $request->input('ride_id');
        $ride = Ride::findOrFail($rideId);
        if (! $request->has('seats_requested') && $request->has('seatsRequested')) {
            $request->merge(['seats_requested' => $request->input('seatsRequested')]);
        }

        return $this->joinStandby($request, $ride);
    }

    public function standbyDestroy(Request $request, StandbyRequest $standby): JsonResponse
    {
        if ($standby->passenger_id !== $request->user()->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }
        $standby->update(['status' => 'CANCELLED']);

        return response()->json(['standby' => $standby->fresh()]);
    }

    public function updateLocation(
        UpdateLocationRequest $request,
        Ride $ride,
        UpdateDriverLocationAction $updateLocation
    ): JsonResponse {
        Gate::authorize('manage', $ride);
        $validated = $request->validated();

        $updated = $updateLocation(
            $ride,
            (float) $validated['lat'],
            (float) $validated['lng'],
            isset($validated['heading']) ? (float) $validated['heading'] : null,
            array_key_exists('live_location_sharing_enabled', $validated)
                ? (bool) $validated['live_location_sharing_enabled']
                : null
        );

        return response()->json(['ride' => (new RideResource($updated))->resolve()]);
    }

    public function driverLive(Ride $ride): JsonResponse
    {
        Gate::authorize('manage', $ride);

        $ride->load([
            'driver',
            'vehicle',
            'bookings' => fn ($q) => $q->with('passenger:id,full_name,phone,average_rating,kyc_status')->latest(),
            'standbyRequests' => fn ($q) => $q->with('passenger:id,full_name')->whereIn('status', ['WAITING', 'OFFERED']),
        ]);

        $pendingOffers = $ride->bookings->whereIn('status', ['PENDING', 'COUNTER_OFFERED'])->values();
        $confirmedPassengers = $ride->bookings->where('status', 'CONFIRMED')->values();

        return response()->json([
            'ride' => (new RideResource($ride))->resolve(),
            'pendingOffers' => BookingResource::collection($pendingOffers)->resolve(),
            'confirmedPassengers' => BookingResource::collection($confirmedPassengers)->resolve(),
        ]);
    }

    public function complete(Ride $ride): JsonResponse
    {
        Gate::authorize('manage', $ride);

        $ride->update(['status' => 'COMPLETED']);
        $ride->bookings()->where('status', 'CONFIRMED')->update(['pickup_stage' => 'COMPLETED']);

        return response()->json(['ride' => (new RideResource($ride->fresh()))->resolve()]);
    }

    public function cancel(Ride $ride, CancelRideCascadeAction $cancelRide): JsonResponse
    {
        Gate::authorize('cancel', $ride);

        return response()->json([
            'ride' => (new RideResource($cancelRide($ride)))->resolve(),
        ]);
    }

    public function joinStandby(Request $request, Ride $ride): JsonResponse
    {
        $validated = $request->validate([
            'seats_requested' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);

        $user = $request->user();
        if ($ride->driver_id === $user->id) {
            return response()->json(['error' => 'Drivers cannot join standby on their own ride'], 422);
        }

        $existing = StandbyRequest::where('ride_id', $ride->id)
            ->where('passenger_id', $user->id)
            ->whereIn('status', ['WAITING', 'OFFERED'])
            ->first();

        if ($existing) {
            return response()->json(['error' => 'You already have an active standby request for this ride'], 409);
        }

        $standby = StandbyRequest::create([
            'ride_id' => $ride->id,
            'passenger_id' => $user->id,
            'seats_requested' => (int) ($validated['seats_requested'] ?? 1),
            'status' => 'WAITING',
        ]);

        return response()->json(['standby' => $standby], 201);
    }

    public function claimStandby(
        Request $request,
        StandbyRequest $standby,
        RideSeatLockInterface $seatLock
    ): JsonResponse {
        if ($standby->passenger_id !== $request->user()->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if ($standby->status !== 'OFFERED') {
            return response()->json(['error' => 'Standby seat is not currently offered'], 409);
        }

        $booking = DB::transaction(function () use ($standby, $request, $seatLock) {
            $ride = $seatLock->lockForUpdate($standby->ride_id);
            $seatLock->decrementSeats($ride, $standby->seats_requested);
            $standby->update(['status' => 'CLAIMED']);

            return $ride->bookings()->create([
                'passenger_id' => $request->user()->id,
                'seats_booked' => $standby->seats_requested,
                'luggage_size' => 'NONE',
                'status' => 'CONFIRMED',
                'offered_price' => $ride->price_per_seat,
                'agreed_price' => $ride->price_per_seat,
                'pickup_name' => $ride->origin_name,
                'pickup_lat' => $ride->origin_lat,
                'pickup_lng' => $ride->origin_lng,
                'pickup_stage' => 'EN_ROUTE',
            ]);
        });

        return response()->json(['booking' => (new BookingResource($booking))->resolve()]);
    }
}
