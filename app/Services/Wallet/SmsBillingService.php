<?php

namespace App\Services\Wallet;

use App\Enums\DeliveryStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\SmsBatch;
use Illuminate\Support\Facades\DB;

/**
 * Connects messages to the wallet: hold the worst case up front, then charge
 * or refund each message once its outcome is known.
 */
class SmsBillingService
{
    public const HELD = 'held';

    public const CHARGED = 'charged';

    public const REFUNDED = 'refunded';

    /** Made with a test key: never touches the wallet. */
    public const NONE = 'none';

    public function __construct(private WalletService $wallet, private CampaignQuoteService $quotes) {}

    /**
     * Hold a campaign's full cost, once.
     *
     * @throws InsufficientBalanceException
     */
    public function holdCampaign(Campaign $campaign): void
    {
        DB::transaction(function () use ($campaign) {
            $campaign->newQuery()->lockForUpdate()->find($campaign->id);
            $campaign->refresh();

            if ($campaign->held_kobo !== null) {
                return;
            }

            $quote = $this->quotes->quoteCampaign($campaign);

            if ($quote['total_kobo'] > 0) {
                $this->wallet->hold(
                    $campaign->user_id,
                    $quote['total_kobo'],
                    $this->describe($campaign->name, $quote['recipients'], $quote['pages'], $quote['price_per_page_kobo']),
                    $campaign,
                    $quote['recipients'],
                );
            }

            $campaign->update([
                'held_kobo' => $quote['total_kobo'],
                'price_per_page_kobo' => $quote['price_per_page_kobo'],
            ]);
        });
    }

    /**
     * Bring the hold in line with the messages actually written. Must run
     * before any of them is sent.
     *
     * @throws InsufficientBalanceException when the list grew past the balance
     */
    public function reconcileCampaign(Campaign $campaign): void
    {
        $needed = (int) $campaign->logs()->where('billing_status', self::HELD)->sum('price_kobo');
        $difference = (int) $campaign->held_kobo - $needed;

        if ($difference > 0) {
            $this->wallet->release($campaign->user_id, $difference, "Unused estimate: {$campaign->name}", $campaign);
        } elseif ($difference < 0) {
            $this->wallet->hold($campaign->user_id, -$difference, "Recipients added: {$campaign->name}", $campaign);
        }

        $campaign->update(['held_kobo' => $needed]);
    }

    public function describe(string $name, int $messages, int $pages, int $priceKobo): string
    {
        return sprintf('%s: %s %s, %s %s at %s', mb_strimwidth($name, 0, 120, '…'),
            number_format($messages), $messages === 1 ? 'message' : 'messages',
            number_format($pages), $pages === 1 ? 'page' : 'pages', formatNaira($priceKobo));
    }

    /**
     * Charge or refund every message in the batch whose outcome is now known.
     * Safe to call any number of times.
     */
    public function settle(SmsBatch $batch): void
    {
        DB::transaction(function () use ($batch) {
            $batch->newQuery()->lockForUpdate()->find($batch->id);

            $charged = $this->move($batch, self::CHARGED, fn ($q) => $q->where('status', 'sent')
                ->whereIn('delivery_status', [DeliveryStatus::Delivered->value, DeliveryStatus::Unconfirmed->value]));

            if ($charged['kobo'] > 0) {
                $this->wallet->capture($batch->user_id, $charged['kobo']);
            }

            $refunded = $this->move($batch, self::REFUNDED, fn ($q) => $q->where(fn ($q) => $q
                ->where('status', 'failed')
                ->orWhere('delivery_status', DeliveryStatus::Undelivered->value)));

            if ($refunded['kobo'] > 0) {
                $this->wallet->release(
                    $batch->user_id,
                    $refunded['kobo'],
                    sprintf('Refund: %s not delivered%s',
                        $refunded['count'] === 1 ? '1 message' : number_format($refunded['count']).' messages',
                        $batch->campaign ? ' ('.mb_strimwidth($batch->campaign->name, 0, 120, '…').')' : ''),
                    $batch->campaign,
                    $refunded['count'],
                );
            }
        }, 3);
    }

    /**
     * @return array{count: int, kobo: int} what actually changed state
     */
    private function move(SmsBatch $batch, string $to, callable $outcome): array
    {
        $total = ['count' => 0, 'kobo' => 0];

        $rows = $outcome($batch->logs()->where('billing_status', self::HELD))->toBase()->get(['id', 'price_kobo']);

        foreach ($rows->groupBy('price_kobo') as $price => $group) {
            foreach ($group->pluck('id')->chunk(500) as $ids) {
                $count = CampaignLog::whereIn('id', $ids)->where('billing_status', self::HELD)->update(['billing_status' => $to]);
                $total['count'] += $count;
                $total['kobo'] += $count * (int) $price;
            }
        }

        return $total;
    }
}
