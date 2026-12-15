<?php

namespace App\Exceptions;

use DomainException;

class InvalidStateTransitionException extends DomainException
{
    public function __construct(string $message = 'Invalid state transition')
    {
        parent::__construct($message);
    }
}
