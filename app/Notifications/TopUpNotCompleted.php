<?php

namespace App\Notifications;

use App\Models\Transaction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class TopUpNotCompleted extends BrandedEmail implements ShouldQueue
{
    public function __construct(public Transaction $transaction) {}

    /** It may have been paid while this was waiting to go. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->transaction->fresh()?->status === Transaction::STATUS_ABANDONED;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('topup-not-completed', "Your top-up didn't go through", [
            'firstName' => self::firstName($notifiable),
            'amount' => formatNaira($this->transaction->amount_kobo),
            'startedAt' => self::when($this->transaction->created_at),
            'reference' => $this->transaction->reference,
            'topupUrl' => route('billing.top-up.create', ['amount' => $this->transaction->amount_kobo]),
        ]);
    }
}
