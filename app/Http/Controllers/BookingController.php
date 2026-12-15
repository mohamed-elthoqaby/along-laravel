<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CancelBookingAction;
use App\Actions\Bookings\HandleCounterOfferAction;
use App\Actions\Bookings\RequestBookingAction;
use App\Actions\Bookings\RespondToBookingAction;
use App\Actions\Bookings\TransitionPickupStageAction;
use App\DTOs\RespondBookingData;
use App\Http\Requests\CounterResponseRequest;
use App\Http\Requests\RespondBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UpdatePickupStageRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function myBookings(Request $request): JsonResponse
    {
        $user = $request->user();

        $bookings = $user->bookings()
            ->with(['ride.driver:id,full_name,phone,average_rating,kyc_status', 'ride.vehicle'])
            ->latest()
            ->get();

        $standby = $user->standbyRequests()
            ->with(['ride.driver:id,full_name'])
            ->whereIn('status', ['WAITING', 'OFFERED'])
            ->latest()
            ->get();

        return response()->json([
            'bookings' => BookingResource::collection($bookings)->resolve(),
            'standby' => $standby,
        ]);
    }

    public function store(StoreBookingRequest $request, RequestBookingAction $requestBooking): JsonResponse
    {
        $booking = $requestBooking($request->user(), $request->validated());

        return response()->json([
            'booking' => (new BookingResource($booking))->resolve(),
        ], 201);
    }

    public function respond(
        RespondBookingRequest $request,
        Booking $booking,
        RespondToBookingAction $respondToBooking
    ): JsonResponse {
        Gate::authorize('respond', $booking);
        $validated = $request->validated();

        $updated = $respondToBooking(
            $booking,
            new RespondBookingData(
                decision: $validated['action'],
                counterOfferPrice: isset($validated['counter_offer_price'])
                    ? (float) $validated['counter_offer_price']
                    : null,
            )
        );

        return response()->json(['booking' => (new BookingResource($updated))->resolve()]);
    }

    public function counterResponse(
        CounterResponseRequest $request,
        Booking $booking,
        HandleCounterOfferAction $handleCounterOffer
    ): JsonResponse {
        Gate::authorize('counterRespond', $booking);
        $validated = $request->validated();

        $updated = $handleCounterOffer(
            $booking,
            $request->user(),
            $validated['action'],
            isset($validated['offered_price']) ? (float) $validated['offered_price'] : null
        );

        return response()->json(['booking' => (new BookingResource($updated))->resolve()]);
    }

    public function pickupStage(
        UpdatePickupStageRequest $request,
        Booking $booking,
        TransitionPickupStageAction $transitionPickupStage
    ): JsonResponse {
        Gate::authorize('view', $booking);

        $updated = $transitionPickupStage(
            $booking,
            $request->user(),
            $request->validated()['stage']
        );

        return response()->json(['booking' => (new BookingResource($updated))->resolve()]);
    }

    public function cancel(
        Request $request,
        Booking $booking,
        CancelBookingAction $cancelBooking
    ): JsonResponse {
        Gate::authorize('cancel', $booking);

        $result = $cancelBooking($booking, $request->user());

        return response()->json([
            'booking' => (new BookingResource($result['booking']))->resolve(),
            'promotedStandby' => $result['promotedStandby'],
        ]);
    }

    public function live(Booking $booking): JsonResponse
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'ride.driver:id,full_name,phone,average_rating,kyc_status',
            'ride.vehicle',
            'passenger:id,full_name,phone',
        ]);

        return response()->json(['booking' => (new BookingResource($booking))->resolve()]);
    }
}
