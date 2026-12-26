<?php

namespace App\Exceptions;

class WalletFrozenException extends RefusedException
{
    public function __construct()
    {
        parent::__construct('wallet_frozen', 'Your wallet is on hold because a card payment was disputed. Please contact support.');
    }
}
