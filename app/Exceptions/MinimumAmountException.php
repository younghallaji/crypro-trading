<?php

namespace App\Exceptions;

use Exception;

class MinimumAmountException extends Exception
{
    public function __construct(string $message = 'Transaction amount is below the minimum required.')
    {
        parent::__construct($message);
    }
}
