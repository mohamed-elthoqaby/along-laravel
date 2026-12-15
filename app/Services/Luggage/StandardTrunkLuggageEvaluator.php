<?php

namespace App\Services\Luggage;

use App\Contracts\LuggageFitEvaluatorInterface;
use App\DTOs\LuggageCheckResult;
use App\Models\Ride;

class StandardTrunkLuggageEvaluator implements LuggageFitEvaluatorInterface
{
    public const UNITS = [
        'NONE' => 0,
        'SMALL' => 1,
        'MEDIUM' => 2,
        'LARGE' => 3,
    ];

    public static function unitsForSize(string $size): int
    {
        return self::UNITS[strtoupper($size)] ?? 0;
    }

    public function usedUnitsForRide(Ride $ride): int
    {
        return (int) $ride->bookings()
            ->whereIn('status', ['CONFIRMED', 'PENDING', 'COUNTER_OFFERED'])
            ->get(['luggage_size'])
            ->sum(fn ($b) => self::unitsForSize($b->luggage_size));
    }

    public function evaluate(Ride $ride, string $luggageSize, int $seatsRequested = 1): LuggageCheckResult
    {
        $ride->loadMissing('vehicle');
        $usedUnits = $this->usedUnitsForRide($ride);
        $requestedUnits = self::unitsForSize($luggageSize);
        $maxUnits = (int) ($ride->vehicle?->trunk_capacity_units ?? 6);
        $totalUnits = $usedUnits + $requestedUnits;

        if ($maxUnits <= 0) {
            $fits = $totalUnits === 0;

            return new LuggageCheckResult(
                status: $fits ? 'FITS_COMFORTABLY' : 'EXCEEDS_CAPACITY',
                tier: $fits ? 'FITS' : 'EXCEEDS_CAPACITY',
                usedUnits: $usedUnits,
                requestedUnits: $requestedUnits,
                totalUnits: $totalUnits,
                maxUnits: 0,
                utilizationPct: $fits ? 0 : 101,
                message: $fits
                    ? 'No luggage selected — ready to ride.'
                    : 'This vehicle has no available trunk capacity for luggage.',
            );
        }

        $ratio = ($totalUnits / $maxUnits) * 100;
        $utilizationPct = (int) round($ratio);

        if ($ratio <= 80) {
            return new LuggageCheckResult(
                status: 'FITS_COMFORTABLY',
                tier: 'FITS',
                usedUnits: $usedUnits,
                requestedUnits: $requestedUnits,
                totalUnits: $totalUnits,
                maxUnits: $maxUnits,
                utilizationPct: $utilizationPct,
                message: "Fits comfortably ({$totalUnits}/{$maxUnits} trunk units used).",
            );
        }

        if ($ratio <= 100) {
            return new LuggageCheckResult(
                status: 'TIGHT_FIT',
                tier: 'TIGHT',
                usedUnits: $usedUnits,
                requestedUnits: $requestedUnits,
                totalUnits: $totalUnits,
                maxUnits: $maxUnits,
                utilizationPct: $utilizationPct,
                message: "Tight fit ({$totalUnits}/{$maxUnits} trunk units). Consider confirming with the driver in chat.",
            );
        }

        return new LuggageCheckResult(
            status: 'EXCEEDS_CAPACITY',
            tier: 'EXCEEDS_CAPACITY',
            usedUnits: $usedUnits,
            requestedUnits: $requestedUnits,
            totalUnits: $totalUnits,
            maxUnits: $maxUnits,
            utilizationPct: $utilizationPct,
            message: "Exceeds trunk capacity ({$totalUnits}/{$maxUnits} units). Choose a smaller bag or message the driver.",
        );
    }
}
