<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\SmsRoute;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Services\Wallet\PricingService;
use App\Services\Wallet\SmsBillingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/**
 * How a campaign is landing, in the words its owner sees.
 */
class CampaignReportService
{
    public const TABS = ['delivered', 'awaiting', 'failed'];

    public function __construct(private PricingService $pricing, private CampaignService $campaigns) {}

    /**
     * @return array{total: int, delivered: int, awaiting: int, failed: int, checking: int, refunded: int, refunded_kobo: int, cost_kobo: int, versions: array}
     */
    public function summary(Campaign $campaign): array
    {
        $rows = $campaign->logs()->toBase()
            ->selectRaw('status, delivery_status, billing_status, version, COUNT(*) as total, SUM(price_kobo) as kobo')
            ->groupBy('status', 'delivery_status', 'billing_status', 'version')
            ->get();

        $delivered = $rows->where('delivery_status', DeliveryStatus::Delivered->value);
        $checking = $rows->where('delivery_status', DeliveryStatus::Checking->value)->sum('total');
        $failed = $checking
            + $rows->where('status', 'failed')->sum('total')
            + $rows->where('delivery_status', DeliveryStatus::Undelivered->value)->sum('total');
        $refunded = $rows->where('billing_status', SmsBillingService::REFUNDED);
        // The list is still being written while a big campaign starts.
        $total = max((int) $campaign->total_recipients, (int) $rows->sum('total'));

        return [
            'total' => $total,
            'delivered' => (int) $delivered->sum('total'),
            'awaiting' => $total - (int) $delivered->sum('total') - (int) $failed,
            'failed' => (int) $failed,
            'checking' => (int) $checking,
            'refunded' => (int) $refunded->sum('total'),
            'refunded_kobo' => (int) $refunded->sum('kobo'),
            'cost_kobo' => (int) $rows->whereIn('billing_status', [SmsBillingService::HELD, SmsBillingService::CHARGED])->sum('kobo'),
            'versions' => collect($campaign->versions ?? [])->map(fn ($text, $i) => [
                'text' => $text,
                'total' => (int) $rows->where('version', $i)->whereNotNull('version')->sum('total'),
                'delivered' => (int) $delivered->where('version', $i)->whereNotNull('version')->sum('total'),
            ])->all(),
        ];
    }

    public function numbers(Campaign $campaign, string $tab): LengthAwarePaginator
    {
        $failed = fn (Builder $q) => $q->where('status', 'failed')
            ->orWhereIn('delivery_status', [DeliveryStatus::Undelivered->value, DeliveryStatus::Checking->value]);

        return CampaignLog::where('campaign_id', $campaign->id)
            ->with('subscriber:id,name')
            ->when($tab === 'delivered', fn ($q) => $q->where('delivery_status', DeliveryStatus::Delivered->value))
            ->when($tab === 'failed', fn ($q) => $q->where($failed))
            ->when($tab === 'awaiting', fn ($q) => $q->where('status', '!=', 'failed')
                ->where(fn ($q) => $q->whereNull('delivery_status')->orWhere('delivery_status', DeliveryStatus::Unconfirmed->value)))
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (CampaignLog $log) => [
                'id' => $log->id,
                'phone' => self::mask($log->phone_number),
                'name' => $log->subscriber?->name,
                'reason' => $log->failureReason(),
                'money' => match (true) {
                    $log->billing_status === SmsBillingService::REFUNDED => 'refunded',
                    ! $log->price_kobo => 'free',
                    $log->delivery_status === DeliveryStatus::Unconfirmed => 'unconfirmed',
                    $tab === 'failed' => 'checking',
                    default => null,
                },
                'price_kobo' => $log->price_kobo,
                'at' => ($log->delivered_at ?? $log->sent_at)?->toIso8601String(),
            ]);
    }

    /**
     * Failures the corporate route can reach, offered once per campaign.
     *
     * @return array{count: int, on_dnd: int, total_kobo: int|null, needs_sender: bool, done: bool}|null
     */
    public function resend(Campaign $campaign): ?array
    {
        if ($campaign->route !== SmsRoute::Promotional) {
            return null;
        }

        $dnd = $campaign->logs()->onDoNotDisturb();
        $ready = self::resendable($campaign)->toBase()->selectRaw('COUNT(*) as total, SUM(message_parts) as pages')->first();
        $price = $this->pricing->pricePerPage(SmsRoute::Corporate);

        return [
            'on_dnd' => $dnd->count(),
            'count' => (int) $ready->total,
            'total_kobo' => $price ? (int) $ready->pages * $price : null,
            'needs_sender' => ! $this->hasCorporateSender($campaign),
            'done' => $campaign->resends()->exists(),
        ];
    }

    /**
     * @throws \Exception with a message for the user
     */
    public function resendOnCorporate(Campaign $campaign, ?int $quotedKobo): ?Campaign
    {
        return Cache::lock("resend-campaign-{$campaign->id}", 30)->get(function () use ($campaign, $quotedKobo) {
            $offer = $this->resend($campaign);

            if (! $offer || $offer['done'] || $offer['count'] === 0) {
                throw new \Exception('There is nothing left to resend for this campaign.');
            }

            if ($offer['needs_sender']) {
                throw new \Exception('Your sender ID needs approval for important updates first.');
            }

            return $this->campaigns->createCampaign([
                'name' => mb_strimwidth("{$campaign->name} (important update)", 0, 255, '…'),
                'message' => $campaign->message,
                'route' => SmsRoute::Corporate->value,
                'sender_id' => $campaign->sender_id,
                'recipient_type' => 'resend',
                'resend_of_id' => $campaign->id,
                'phone_numbers' => self::resendable($campaign)->pluck('phone_number')->all(),
                'dispatch_now' => true,
                'quoted_kobo' => $quotedKobo,
            ], $campaign->user);
        }) ?: null;
    }

    /** Only messages already paid back, so nobody pays twice for one person. */
    private static function resendable(Campaign $campaign): HasMany
    {
        return $campaign->logs()->onDoNotDisturb()->where('billing_status', SmsBillingService::REFUNDED);
    }

    private function hasCorporateSender(Campaign $campaign): bool
    {
        return SenderId::where('user_id', $campaign->user_id)->approved()
            ->whereNotNull('corporate_approved_at')->where('sender_id', $campaign->sender_id)->exists();
    }

    private static function mask(string $phone): string
    {
        $local = formatPhoneNumber($phone);

        return strlen($local) < 8 ? $phone : substr($local, 0, 4).' *** '.substr($local, -4);
    }
}
