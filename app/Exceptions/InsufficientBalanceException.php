<?php

namespace App\Exceptions;

class InsufficientBalanceException extends \Exception
{
    public function __construct(public readonly int $neededKobo, public readonly int $balanceKobo)
    {
        parent::__construct(sprintf(
            'This costs %s but your wallet has %s. Top up at least %s, then send again.',
            formatNaira($neededKobo),
            formatNaira($balanceKobo),
            formatNaira($neededKobo - $balanceKobo),
        ));
    }
}
