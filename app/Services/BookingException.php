<?php

namespace App\Services;

class BookingException extends \RuntimeException
{
    public function __construct(string $message, public bool $taken = false)
    {
        parent::__construct($message);
    }
}
