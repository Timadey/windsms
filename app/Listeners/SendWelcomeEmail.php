<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\WelcomeEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendWelcomeEmail implements ShouldQueue
{
    public function handle(Verified $event): void
    {
        // Changing the address later means confirming again, but only new
        // users are welcomed.
        $first = User::whereKey($event->user->getKey())->whereNull('welcomed_at')->update(['welcomed_at' => now()]) === 1;

        if ($first) {
            $event->user->notify(new WelcomeEmail);
        }
    }
}
