<?php

namespace App\Notifications;

use App\Models\Campaign;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class FailedMessagesRefunded extends BrandedEmail implements ShouldQueue
{
    public function __construct(public Campaign $campaign, public int $messages, public int $kobo) {}

    public function toMail(object $notifiable): MailMessage
    {
        $amount = formatNaira($this->kobo);

        return self::email('refund-added', "{$amount} refunded to your windsms wallet", [
            'firstName' => self::firstName($notifiable),
            'campaignName' => $this->campaign->name,
            'failedCount' => number_format($this->messages),
            'refundAmount' => $amount,
            'newBalance' => formatNaira($notifiable->wallet_balance_kobo),
            'reportUrl' => route('campaigns.report', ['campaign' => $this->campaign, 'tab' => 'failed']),
        ]);
    }
}
