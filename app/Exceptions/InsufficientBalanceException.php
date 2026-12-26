<?php

namespace App\Exceptions;

class InsufficientBalanceException extends RefusedException
{
    public function __construct(public readonly int $neededKobo, public readonly int $balanceKobo)
    {
        parent::__construct('insufficient_balance', sprintf(
            'This costs %s but your wallet has %s. Top up at least %s, then send again.',
            formatNaira($neededKobo),
            formatNaira($balanceKobo),
            formatNaira($neededKobo - $balanceKobo),
        ), details: ['balance_kobo' => $balanceKobo, 'required_kobo' => $neededKobo]);
    }
}
