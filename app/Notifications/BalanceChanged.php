<?php

namespace App\Notifications;

use App\Models\BalanceChange;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** Tells a customer that the windsms team changed their balance. */
class BalanceChanged extends BrandedEmail implements ShouldQueue
{
    public function __construct(public BalanceChange $change) {}

    public function toMail(object $notifiable): MailMessage
    {
        $amount = formatNaira(abs($this->change->amount_kobo));
        $added = $this->change->amount_kobo > 0;

        return self::email('balance-changed', $added ? "{$amount} was added to your wallet" : "{$amount} was deducted from your wallet", [
            'title' => $added ? "{$amount} was added to your wallet" : "{$amount} was deducted from your wallet",
            'firstName' => self::firstName($notifiable),
            'intro' => $added ? "the windsms team added {$amount} to your wallet." : "the windsms team deducted {$amount} from your wallet.",
            'reason' => $this->change->reason,
            'newBalance' => formatNaira($this->change->balance_after_kobo),
            'changedAt' => self::when($this->change->created_at),
            'walletUrl' => route('billing.index'),
        ]);
    }
}
