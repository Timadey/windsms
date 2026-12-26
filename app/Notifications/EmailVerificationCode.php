<?php

namespace App\Notifications;

use App\Services\EmailCodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationCode extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->code} is your windsms code")
            ->greeting('Confirm your email')
            ->line('Enter this code in windsms to finish creating your account:')
            ->line("**{$this->code}**")
            ->line('It works for '.EmailCodeService::MINUTES.' minutes. If you did not sign up, you can ignore this email.')
            ->salutation('windsms');
    }
}
