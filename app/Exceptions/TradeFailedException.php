<?php

namespace App\Exceptions;

use Exception;

class TradeFailedException extends Exception
{
    public function __construct(string $message = 'Trade execution failed. Please try again.')
    {
        parent::__construct($message);
    }
}
