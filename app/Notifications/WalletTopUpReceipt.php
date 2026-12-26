<?php

namespace App\Notifications;

use App\Enums\SmsRoute;
use App\Models\Transaction;
use App\Models\WalletEntry;
use App\Services\Wallet\PricingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class WalletTopUpReceipt extends BrandedEmail implements ShouldQueue
{
    public function __construct(public Transaction $transaction) {}

    public function toMail(object $notifiable): MailMessage
    {
        $credit = WalletEntry::where('transaction_id', $this->transaction->id)->firstOrFail();
        $amount = formatNaira($this->transaction->amount_kobo);

        return self::email('topup-received', "{$amount} added to your windsms wallet", [
            'firstName' => self::firstName($notifiable),
            'amountCredited' => $amount,
            'fee' => formatNaira($this->transaction->fee_kobo),
            'totalPaid' => formatNaira($this->transaction->totalKobo()),
            'approxMessages' => self::messages($this->transaction->amount_kobo),
            'paymentMethod' => $this->transaction->paid_with ?? 'Online payment',
            'paidAt' => self::when($credit->created_at),
            'reference' => $this->transaction->reference,
            'newBalance' => formatNaira($credit->balance_after_kobo),
            'newCampaignUrl' => route('campaigns.create'),
        ]);
    }

    /** How many one-page promo messages this buys, or null without a price. */
    public static function messages(int $kobo): ?string
    {
        $price = app(PricingService::class)->pricePerPage(SmsRoute::Promotional);

        return $price ? number_format(intdiv($kobo, $price)) : null;
    }
}
