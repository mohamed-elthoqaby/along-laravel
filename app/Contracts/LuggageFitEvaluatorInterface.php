<?php

namespace App\Contracts;

use App\DTOs\LuggageCheckResult;
use App\Models\Ride;

interface LuggageFitEvaluatorInterface
{
    public function evaluate(Ride $ride, string $luggageSize, int $seatsRequested = 1): LuggageCheckResult;

    public function usedUnitsForRide(Ride $ride): int;
}
