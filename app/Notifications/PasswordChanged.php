<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;

class PasswordChanged extends BrandedEmail implements ShouldQueue
{
    public Carbon $changedAt;

    public function __construct()
    {
        $this->changedAt = now();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('password-changed', 'Your windsms password was changed', [
            'firstName' => self::firstName($notifiable),
            'changedAt' => self::when($this->changedAt),
            'forgotUrl' => route('password.request'),
        ]);
    }
}
