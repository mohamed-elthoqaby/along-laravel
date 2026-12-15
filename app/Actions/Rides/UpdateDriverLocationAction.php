<?php

namespace App\Actions\Rides;

use App\Models\Ride;

class UpdateDriverLocationAction
{
    public function __invoke(
        Ride $ride,
        float $lat,
        float $lng,
        ?float $heading = null,
        ?bool $sharingEnabled = null
    ): Ride {
        $payload = [
            'driver_lat' => $lat,
            'driver_lng' => $lng,
            'driver_heading' => $heading,
            'driver_location_updated_at' => now(),
        ];

        if ($sharingEnabled !== null) {
            $payload['live_location_sharing_enabled'] = $sharingEnabled;
        }

        $ride->update($payload);

        return $ride->fresh();
    }
}
