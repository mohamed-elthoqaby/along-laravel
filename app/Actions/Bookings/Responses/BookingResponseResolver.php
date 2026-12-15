<?php

namespace App\Actions\Bookings\Responses;

use App\Contracts\BookingResponseHandlerInterface;
use App\Exceptions\InvalidStateTransitionException;

class BookingResponseResolver
{
    /**
     * @param  iterable<BookingResponseHandlerInterface>  $handlers
     */
    public function __construct(private readonly iterable $handlers) {}

    public function resolve(string $decision): BookingResponseHandlerInterface
    {
        foreach ($this->handlers as $handler) {
            if ($handler->supports($decision)) {
                return $handler;
            }
        }

        throw new InvalidStateTransitionException("Unsupported booking response decision: {$decision}");
    }
}
