<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientBalanceException;

abstract class Controller
{
    /**
     * What to tell the user. Only plain exceptions are written for them; the
     * rest can hold queries or settings.
     */
    protected function reason(\Exception $e): string
    {
        if ($e::class === \Exception::class || $e instanceof InsufficientBalanceException) {
            return $e->getMessage();
        }

        report($e);

        return 'Something went wrong on our side. Please try again.';
    }
}
