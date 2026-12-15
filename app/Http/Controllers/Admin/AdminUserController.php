<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ToggleUserBanAction;
use App\Actions\Admin\UpdateUserKycStatusAction;
use App\Actions\Admin\UpdateUserRoleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminFilterRequest;
use App\Http\Requests\Admin\ToggleBanRequest;
use App\Http\Requests\Admin\UpdateKycRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\RideResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\VehicleResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    public function index(AdminFilterRequest $request): Response
    {
        $search = trim((string) $request->validated('search', ''));
        $filter = (string) $request->validated('filter', 'all');

        $query = User::query()->withCount(['vehicles', 'drivenRides', 'bookings'])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        match ($filter) {
            'pending_kyc' => $query->where('kyc_status', 'PENDING'),
            'verified' => $query->where('kyc_status', 'VERIFIED'),
            'banned' => $query->where('is_banned', true),
            'admins' => $query->where('role', 'ADMIN'),
            default => null,
        };

        $users = $query->get();

        return Inertia::render('Admin/Users', [
            'users' => UserResource::collection($users)->resolve(),
            'filters' => ['search' => $search, 'filter' => $filter],
            'adminBadges' => [
                'pendingKyc' => User::where('kyc_status', 'PENDING')->count(),
            ],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        $user->load([
            'vehicles',
            'drivenRides' => fn ($q) => $q->with('vehicle')->latest()->limit(8),
            'bookings' => fn ($q) => $q->with(['ride.driver'])->latest()->limit(8),
        ]);

        return response()->json([
            'user' => (new UserResource($user))->resolve(),
            'vehicles' => VehicleResource::collection($user->vehicles)->resolve(),
            'rides' => RideResource::collection($user->drivenRides)->resolve(),
            'bookings' => BookingResource::collection($user->bookings)->resolve(),
        ]);
    }

    public function updateKyc(
        UpdateKycRequest $request,
        User $user,
        UpdateUserKycStatusAction $updateKyc
    ): JsonResponse {
        $updated = $updateKyc($user, $request->validated('kyc_status'));

        return response()->json(['user' => (new UserResource($updated))->resolve()]);
    }

    public function toggleBan(
        ToggleBanRequest $request,
        User $user,
        ToggleUserBanAction $toggleBan
    ): JsonResponse {
        $updated = $toggleBan($request->user(), $user, (bool) $request->validated('is_banned'));

        return response()->json(['user' => (new UserResource($updated))->resolve()]);
    }

    public function updateRole(
        UpdateUserRoleRequest $request,
        User $user,
        UpdateUserRoleAction $updateRole
    ): JsonResponse {
        $updated = $updateRole($request->user(), $user, $request->validated('role'));

        return response()->json(['user' => (new UserResource($updated))->resolve()]);
    }
}
