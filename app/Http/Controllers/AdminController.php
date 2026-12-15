<?php

namespace App\Http\Controllers;

use App\Http\Resources\RideResource;
use App\Http\Resources\UserResource;
use App\Models\Booking;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin');
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'totalUsers' => User::count(),
            'totalRides' => Ride::count(),
            'openRides' => Ride::where('status', 'OPEN')->count(),
            'totalBookings' => Booking::count(),
            'pendingKyc' => User::where('kyc_status', 'PENDING')->count(),
        ]);
    }

    public function users(): JsonResponse
    {
        return response()->json([
            'users' => UserResource::collection(User::latest()->get())->resolve(),
        ]);
    }

    public function rides(): JsonResponse
    {
        return response()->json([
            'rides' => RideResource::collection(Ride::with(['driver', 'vehicle'])->latest()->get())->resolve(),
        ]);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $merge = [];
        if (! $request->has('kyc_status') && $request->has('kycStatus')) {
            $merge['kyc_status'] = $request->input('kycStatus');
        }
        if (! $request->has('is_banned') && $request->has('isBanned')) {
            $merge['is_banned'] = $request->input('isBanned');
        }
        if ($merge) {
            $request->merge($merge);
        }

        $validated = $request->validate([
            'kyc_status' => ['nullable', 'string', 'in:UNVERIFIED,PENDING,VERIFIED'],
            'is_banned' => ['nullable', 'boolean'],
        ]);

        $payload = [];
        if (array_key_exists('kyc_status', $validated) && $validated['kyc_status'] !== null) {
            $payload['kyc_status'] = $validated['kyc_status'];
        }
        if (array_key_exists('is_banned', $validated) && $validated['is_banned'] !== null) {
            $payload['is_banned'] = (bool) $validated['is_banned'];
        }

        $user->update($payload);

        return response()->json(['user' => (new UserResource($user->fresh()))->resolve()]);
    }

    public function deleteRide(Ride $ride): JsonResponse
    {
        $ride->delete();

        return response()->json(['deleted' => true]);
    }
}
