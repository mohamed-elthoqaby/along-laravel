<?php

namespace App\Actions\Admin;

use App\Actions\Rides\CancelRideCascadeAction;
use App\Models\Ride;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class DeleteVehicleAction
{
    public function __construct(
        private readonly CancelRideCascadeAction $cancelRideCascade,
    ) {}

    public function __invoke(Vehicle $vehicle): void
    {
        DB::transaction(function () use ($vehicle) {
            $activeRides = Ride::where('vehicle_id', $vehicle->id)
                ->where('status', 'OPEN')
                ->get();

            foreach ($activeRides as $ride) {
                ($this->cancelRideCascade)($ride);
            }

            $vehicle->delete();
        });
    }
}
