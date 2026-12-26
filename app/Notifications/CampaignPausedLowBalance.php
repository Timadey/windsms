<?php

namespace App\Notifications;

use App\Models\Campaign;
use App\Services\Wallet\CampaignQuoteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The whole cost is set aside before the first message goes, so a campaign
 * the wallet cannot cover has not started at all.
 */
class CampaignPausedLowBalance extends BrandedEmail implements ShouldQueue
{
    public function __construct(public Campaign $campaign) {}

    /** They may have topped up and sent it in the meantime. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->campaign->fresh()?->status === 'paused';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $quote = app(CampaignQuoteService::class)->quoteCampaign($this->campaign);
        $short = max(0, $quote['total_kobo'] - $notifiable->wallet_balance_kobo);

        return self::email('campaign-paused-balance', "{$this->campaign->name} is paused: your wallet is short", [
            'firstName' => self::firstName($notifiable),
            'campaignName' => $this->campaign->name,
            'totalCount' => number_format($quote['recipients']),
            'amountNeeded' => formatNaira($quote['total_kobo']),
            'balance' => formatNaira($notifiable->wallet_balance_kobo),
            'topupUrl' => route('billing.top-up.create', [
                'amount' => (int) ceil($short / 500_00) * 500_00,
                'return' => "campaign:{$this->campaign->id}",
            ]),
        ]);
    }
}
