<?php

namespace App\Exceptions;

use DomainException;

class InsufficientSeatsException extends DomainException
{
    public function __construct(string $message = 'Not enough available seats')
    {
        parent::__construct($message);
    }
}
