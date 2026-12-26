<?php

namespace App\Exceptions;

class WalletFrozenException extends \Exception
{
    public function __construct()
    {
        parent::__construct('Your wallet is on hold because a card payment was disputed. Please contact support.');
    }
}
