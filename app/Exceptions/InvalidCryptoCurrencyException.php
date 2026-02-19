<?php

namespace App\Exceptions;

use Exception;

class InvalidCryptoCurrencyException extends Exception
{
    public function __construct(string $currency)
    {
        parent::__construct("Unsupported cryptocurrency: {$currency}");
    }
}
