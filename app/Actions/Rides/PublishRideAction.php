<?php

namespace App\Actions\Rides;

use App\Exceptions\VehicleRequiredException;
use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PublishRideAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(User $driver, array $data): Ride
    {
        $vehicle = Vehicle::where('id', $data['vehicle_id'] ?? 0)
            ->where('owner_id', $driver->id)
            ->first();

        if (! $vehicle) {
            throw new VehicleRequiredException('Please register and select your vehicle before publishing a ride.');
        }

        $totalSeats = (int) $data['total_seats'];
        if ($totalSeats < 1 || $totalSeats > $vehicle->max_seats) {
            throw new HttpException(422, "Seats must be between 1 and {$vehicle->max_seats}.");
        }

        return Ride::create([
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'origin_name' => $data['origin_name'],
            'origin_lat' => (float) $data['origin_lat'],
            'origin_lng' => (float) $data['origin_lng'],
            'destination_name' => $data['destination_name'],
            'destination_lat' => (float) $data['destination_lat'],
            'destination_lng' => (float) $data['destination_lng'],
            'departure_time' => $data['departure_time'],
            'total_seats' => $totalSeats,
            'available_seats' => $totalSeats,
            'price_per_seat' => (float) $data['price_per_seat'],
            'instant_booking' => (bool) ($data['instant_booking'] ?? false),
            'amenities' => $data['amenities'] ?? ['AC'],
            'status' => 'OPEN',
            'driver_lat' => (float) $data['origin_lat'],
            'driver_lng' => (float) $data['origin_lng'],
            'live_location_sharing_enabled' => (bool) ($data['live_location_sharing_enabled'] ?? true),
        ]);
    }
}
