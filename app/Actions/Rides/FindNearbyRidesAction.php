<?php

namespace App\Actions\Rides;

use App\Contracts\SpatialSearchStrategyInterface;
use App\Models\Ride;
use Illuminate\Support\Collection;

class FindNearbyRidesAction
{
    public function __construct(
        private readonly SpatialSearchStrategyInterface $spatialSearch,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __invoke(array $filters = []): Collection
    {
        $lat = isset($filters['lat']) && is_numeric($filters['lat']) ? (float) $filters['lat'] : null;
        $lng = isset($filters['lng']) && is_numeric($filters['lng']) ? (float) $filters['lng'] : null;
        $k = isset($filters['k']) && is_numeric($filters['k']) ? (int) $filters['k'] : null;
        $radiusKm = isset($filters['radiusKm']) && is_numeric($filters['radiusKm'])
            ? (float) $filters['radiusKm']
            : ($k !== null ? max(15.0, $k * 20.0) : 80.0);
        $sortBy = (string) ($filters['sortBy'] ?? $filters['sort'] ?? 'earliest');

        if (! isset($filters['destination']) && isset($filters['dest'])) {
            $filters['destination'] = $filters['dest'];
        }

        if ($lat !== null && $lng !== null) {
            $rides = $this->spatialSearch->findNearby($lat, $lng, $radiusKm, $filters);
        } else {
            $includeFull = filter_var($filters['includeFull'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $verifiedOnly = filter_var($filters['verifiedOnly'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $originQuery = trim((string) ($filters['origin'] ?? ''));
            $destQuery = trim((string) ($filters['destination'] ?? ''));

            $query = Ride::query()
                ->with(['driver', 'vehicle'])
                ->withCount(['standbyRequests as standby_count' => fn ($q) => $q->whereIn('status', ['WAITING', 'OFFERED'])])
                ->where('status', 'OPEN');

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

            $rides = $query->get();
        }

        return match ($sortBy) {
            'lowestPrice' => $rides->sortBy('price_per_seat')->values(),
            'highestRating' => $rides->sortByDesc(fn (Ride $r) => $r->driver?->average_rating ?? 0)->values(),
            default => $rides->sortBy('departure_time')->values(),
        };
    }
}
