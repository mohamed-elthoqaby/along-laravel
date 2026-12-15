<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Rides\CancelRideCascadeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminFilterRequest;
use App\Http\Resources\RideResource;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminRideController extends Controller
{
    public function index(AdminFilterRequest $request): Response
    {
        $search = trim((string) $request->validated('search', ''));
        $status = strtoupper((string) $request->validated('status', 'ALL'));

        $query = Ride::query()
            ->with([
                'driver:id,full_name,email,phone,kyc_status,average_rating',
                'vehicle',
                'bookings.passenger:id,full_name,phone',
                'chatRooms:id,ride_id,driver_id,passenger_id',
            ])
            ->withCount(['bookings', 'standbyRequests as standby_count' => fn ($q) => $q->whereIn('status', ['WAITING', 'OFFERED'])])
            ->latest('departure_time');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('origin_name', 'like', "%{$search}%")
                    ->orWhere('destination_name', 'like', "%{$search}%")
                    ->orWhereHas('driver', fn ($dq) => $dq->where('full_name', 'like', "%{$search}%"));
            });
        }

        if (in_array($status, ['OPEN', 'COMPLETED', 'CANCELLED'], true)) {
            $query->where('status', $status);
        }

        return Inertia::render('Admin/Rides', [
            'rides' => RideResource::collection($query->get())->resolve(),
            'filters' => ['search' => $search, 'status' => $status],
            'adminBadges' => [
                'pendingKyc' => User::where('kyc_status', 'PENDING')->count(),
            ],
        ]);
    }

    public function cancel(Ride $ride, CancelRideCascadeAction $cancelRide): JsonResponse
    {
        $cancelled = $cancelRide($ride);

        return response()->json([
            'ride' => (new RideResource($cancelled->load(['driver', 'vehicle'])))->resolve(),
        ]);
    }

    public function destroy(Ride $ride): JsonResponse
    {
        $ride->delete();

        return response()->json(['deleted' => true]);
    }
}
