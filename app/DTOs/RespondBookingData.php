<?php

namespace App\DTOs;

final readonly class RespondBookingData
{
    public function __construct(
        public string $decision, // ACCEPT | COUNTER_OFFER | REJECT
        public ?float $counterOfferPrice = null,
    ) {}
}
