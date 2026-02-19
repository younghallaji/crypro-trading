<?php

namespace App\Exceptions;

use Exception;

class RatesUnavailableException extends Exception
{
    public function __construct(string $message = 'Exchange rates are currently unavailable. Please try again later.')
    {
        parent::__construct($message);
    }
}
