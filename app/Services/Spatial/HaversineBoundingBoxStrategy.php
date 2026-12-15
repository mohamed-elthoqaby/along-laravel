<?php

namespace App\Services\Spatial;

use App\Contracts\SpatialSearchStrategyInterface;
use App\Models\Ride;
use Illuminate\Support\Collection;

class HaversineBoundingBoxStrategy implements SpatialSearchStrategyInterface
{
    public function findNearby(float $lat, float $lng, float $radiusKm, array $filters = []): Collection
    {
        $includeFull = filter_var($filters['includeFull'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $verifiedOnly = filter_var($filters['verifiedOnly'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $originQuery = trim((string) ($filters['origin'] ?? ''));
        $destQuery = trim((string) ($filters['destination'] ?? ''));

        $latDelta = $radiusKm / 111.0;
        $cosLat = max(0.01, cos(deg2rad($lat)));
        $lngDelta = $radiusKm / (111.0 * $cosLat);

        $query = Ride::query()
            ->with(['driver', 'vehicle'])
            ->withCount(['standbyRequests as standby_count' => fn ($q) => $q->whereIn('status', ['WAITING', 'OFFERED'])])
            ->where('status', 'OPEN')
            ->whereBetween('origin_lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('origin_lng', [$lng - $lngDelta, $lng + $lngDelta]);

        if (! $includeFull) {
            $query->where('available_seats', '>', 0);
        }

        if ($verifiedOnly) {
            $query->whereHas('driver', fn ($q) => $q->where('kyc_status', 'VERIFIED'));
        }

        if ($originQuery !== '') {
            $query->where('origin_name', 'like', '%'.$originQuery.'%');
        }

        if ($destQuery !== '') {
            $query->where('destination_name', 'like', '%'.$destQuery.'%');
        }

        return $query->get()
            ->map(function (Ride $ride) use ($lat, $lng) {
                $ride->setAttribute(
                    'distance_km',
                    round($this->haversineKm($lat, $lng, $ride->origin_lat, $ride->origin_lng), 2)
                );

                return $ride;
            })
            ->filter(fn (Ride $ride) => $ride->distance_km <= $radiusKm)
            ->values();
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }
}
