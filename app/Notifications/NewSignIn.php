<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;

class NewSignIn extends BrandedEmail implements ShouldQueue
{
    public Carbon $signedInAt;

    public function __construct(public string $device)
    {
        $this->signedInAt = now();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('new-sign-in', 'New sign-in to your windsms account', [
            'firstName' => self::firstName($notifiable),
            'device' => $this->device,
            'signedInAt' => self::when($this->signedInAt),
            'forgotUrl' => route('password.request'),
        ]);
    }
}
