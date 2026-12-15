<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface SpatialSearchStrategyInterface
{
    /**
     * Find OPEN rides near the given coordinate within radiusKm.
     *
     * @param  array<string, mixed>  $filters
     */
    public function findNearby(float $lat, float $lng, float $radiusKm, array $filters = []): Collection;
}
