<?php

namespace App\Listeners;

use App\Notifications\TwoFactorChanged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class NoticeTwoFactorChange
{
    public function handle(TwoFactorAuthenticationConfirmed|TwoFactorAuthenticationDisabled $event): void
    {
        // Leaving setup halfway also counts as "disabled", but nothing changed.
        if ($event->user->wasChanged('two_factor_confirmed_at')) {
            $event->user->notify(new TwoFactorChanged($event instanceof TwoFactorAuthenticationConfirmed));
        }
    }
}
