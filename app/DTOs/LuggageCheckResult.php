<?php

namespace App\DTOs;

final readonly class LuggageCheckResult
{
    public function __construct(
        public string $status, // FITS_COMFORTABLY | TIGHT_FIT | EXCEEDS_CAPACITY
        public string $tier,   // FITS | TIGHT | EXCEEDS_CAPACITY
        public int $usedUnits,
        public int $requestedUnits,
        public int $totalUnits,
        public int $maxUnits,
        public int $utilizationPct,
        public string $message,
    ) {}

    public function exceedsCapacity(): bool
    {
        return $this->status === 'EXCEEDS_CAPACITY';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'tier' => $this->tier,
            'usedUnits' => $this->usedUnits,
            'requestedUnits' => $this->requestedUnits,
            'totalUnits' => $this->totalUnits,
            'maxUnits' => $this->maxUnits,
            'utilizationPct' => $this->utilizationPct,
            'message' => $this->message,
        ];
    }
}
