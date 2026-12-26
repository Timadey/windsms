<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\WalletFrozenException;

abstract class Controller
{
    /**
     * What to tell the user. Only plain exceptions are written for them; the
     * rest can hold queries or settings.
     */
    protected function reason(\Exception $e): string
    {
        if ($e::class === \Exception::class || $e instanceof InsufficientBalanceException || $e instanceof WalletFrozenException) {
            return $e->getMessage();
        }

        report($e);

        return 'Something went wrong on our side. Please try again.';
    }
}
