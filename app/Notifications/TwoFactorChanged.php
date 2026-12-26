<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;

class TwoFactorChanged extends BrandedEmail implements ShouldQueue
{
    public Carbon $changedAt;

    public function __construct(public bool $on)
    {
        $this->changedAt = now();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $state = $this->on ? 'on' : 'off';

        return self::email('two-factor-changed', "Two-step sign-in was turned {$state}", [
            'firstName' => self::firstName($notifiable),
            'state' => $state,
            'changedAt' => self::when($this->changedAt),
            'securityUrl' => route('two-factor.show'),
        ]);
    }
}
