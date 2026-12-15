<?php

namespace App\Exceptions;

use DomainException;

class TrunkCapacityExceededException extends DomainException
{
    public function __construct(string $message = 'Exceeds trunk capacity')
    {
        parent::__construct($message);
    }
}
