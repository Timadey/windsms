<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowBalance extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $balanceKobo, public int $thresholdKobo) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your windsms balance is '.formatNaira($this->balanceKobo))
            ->greeting('Your balance is running low')
            ->line('You asked us to tell you when your wallet goes under '.formatNaira($this->thresholdKobo).'. It now has '.formatNaira($this->balanceKobo).'.')
            ->action('Top up wallet', route('billing.top-up.create'))
            ->line('You can change or turn off this reminder on the Wallet page.')
            ->salutation('windsms');
    }
}
