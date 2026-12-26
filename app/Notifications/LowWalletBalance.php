<?php

namespace App\Notifications;

use App\Models\Campaign;
use App\Models\User;
use App\Services\Wallet\CampaignQuoteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** For people who asked on the Wallet page to be told under a set amount. */
class LowWalletBalance extends BrandedEmail implements ShouldQueue
{
    public function __construct(public int $balanceKobo) {}

    public function toMail(object $notifiable): MailMessage
    {
        return self::email('low-balance', 'Your windsms wallet is running light', $this->nextCampaign($notifiable) + [
            'firstName' => self::firstName($notifiable),
            'balance' => formatNaira($this->balanceKobo),
            'approxMessages' => WalletTopUpReceipt::messages($this->balanceKobo) ?? '0',
            'topupUrl' => route('billing.top-up.create'),
            'settingsUrl' => route('billing.index'),
        ]);
    }

    /** @return array{scheduledName?: string, scheduledAt?: string, scheduledCost?: string} */
    private function nextCampaign(User $user): array
    {
        $campaign = Campaign::where('user_id', $user->id)->where('status', 'scheduled')->where('dispatch_at', '>', now())->orderBy('dispatch_at')->first();
        // The reminder matters more than this extra line.
        $quote = $campaign ? rescue(fn () => app(CampaignQuoteService::class)->quoteCampaign($campaign)) : null;

        return $quote ? [
            'scheduledName' => $campaign->name,
            'scheduledAt' => self::when($campaign->dispatch_at),
            'scheduledCost' => formatNaira($quote['total_kobo']),
        ] : [];
    }
}
