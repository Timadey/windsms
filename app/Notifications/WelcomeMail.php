<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public $user) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to windsms')
            ->greeting('Hi '.$this->user->name.',')
            ->line('Your account is ready. Three things get you sending: top up your wallet, add your customers, and request a sender ID. We approve sender IDs in 24 to 72 hours.')
            ->action('Get set up', route('dashboard'))
            ->line('Need help getting started? Reply to this email — we’re happy to assist.')
            ->salutation('The windsms team');
    }
}
