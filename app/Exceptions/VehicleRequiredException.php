<?php

namespace App\Exceptions;

use DomainException;

class VehicleRequiredException extends DomainException
{
    public function __construct(string $message = 'Please register and select your vehicle before publishing a ride.')
    {
        parent::__construct($message);
    }
}
