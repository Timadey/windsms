<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class WelcomeEmail extends BrandedEmail implements ShouldQueue
{
    public function toMail(object $notifiable): MailMessage
    {
        $name = self::firstName($notifiable);

        return self::email('welcome', $name === 'there' ? 'Welcome to windsms' : "Welcome to windsms, {$name}", [
            'firstName' => $name,
            'dashboardUrl' => route('dashboard'),
        ]);
    }
}
