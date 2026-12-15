<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vehicles = $request->user()->vehicles()->latest()->get();

        return response()->json([
            'vehicles' => VehicleResource::collection($vehicles)->resolve(),
        ]);
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $vehicle = Vehicle::create([
            'owner_id' => $user->id,
            'make' => $validated['make'],
            'model' => $validated['model'],
            'year' => (int) ($validated['year'] ?? date('Y')),
            'color' => $validated['color'],
            'plate_number' => $validated['plate_number'],
            'max_seats' => (int) ($validated['max_seats'] ?? 4),
            'trunk_capacity_units' => (int) ($validated['trunk_capacity_units'] ?? 6),
            'trunk_description' => $validated['trunk_description'] ?? 'Standard sedan trunk',
        ]);

        if ($user->role === 'PASSENGER') {
            $user->update(['role' => 'DRIVER']);
        }

        return response()->json(['vehicle' => (new VehicleResource($vehicle))->resolve()], 201);
    }
}
