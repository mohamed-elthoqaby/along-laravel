<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\DeleteVehicleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminFilterRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminVehicleController extends Controller
{
    public function index(AdminFilterRequest $request): Response
    {
        $search = trim((string) $request->validated('search', ''));

        $query = Vehicle::query()->with('owner:id,full_name,email,phone')->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('make', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('plate_number', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('full_name', 'like', "%{$search}%"));
            });
        }

        $vehicles = $query->get()->map(fn ($v) => [
            'id' => (string) $v->id,
            'make' => $v->make,
            'model' => $v->model,
            'year' => (int) $v->year,
            'color' => $v->color,
            'plateNumber' => $v->plate_number,
            'maxSeats' => (int) $v->max_seats,
            'trunkCapacityUnits' => (int) $v->trunk_capacity_units,
            'trunkDescription' => $v->trunk_description,
            'owner' => $v->owner ? [
                'id' => (string) $v->owner->id,
                'name' => $v->owner->full_name,
                'email' => $v->owner->email,
                'phone' => $v->owner->phone,
            ] : null,
        ])->values()->all();

        return Inertia::render('Admin/Vehicles', [
            'vehicles' => $vehicles,
            'filters' => ['search' => $search],
            'adminBadges' => [
                'pendingKyc' => User::where('kyc_status', 'PENDING')->count(),
            ],
        ]);
    }

    public function destroy(Vehicle $vehicle, DeleteVehicleAction $deleteVehicle): JsonResponse
    {
        $deleteVehicle($vehicle);

        return response()->json(['deleted' => true]);
    }
}
