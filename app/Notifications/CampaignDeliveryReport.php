<?php

namespace App\Notifications;

use App\Enums\SmsRoute;
use App\Models\Campaign;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;

class CampaignDeliveryReport extends BrandedEmail implements ShouldQueue
{
    /** @param  array  $summary  from CampaignReportService, as it stood when this was decided */
    public function __construct(public Campaign $campaign, public array $summary) {}

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->summary;
        $share = self::shares([$s['delivered'], $s['awaiting'], $s['failed']]);
        [$delivered, $total] = [number_format($s['delivered']), number_format($s['total'])];

        return self::email('campaign-report', "{$this->campaign->name}: {$delivered} of {$total} delivered", [
            'firstName' => self::firstName($notifiable),
            'campaignName' => $this->campaign->name,
            'totalCount' => $total,
            'deliveredCount' => $delivered,
            'awaitingCount' => number_format($s['awaiting']),
            'failedCount' => number_format($s['failed']),
            'deliveredPct' => (string) $share[0],
            'awaitingPct' => (string) $share[1],
            'failedPct' => (string) $share[2],
            'sentAt' => self::when(Carbon::parse($this->campaign->logs()->min('sent_at') ?? $this->campaign->completed_at)),
            'route' => $this->campaign->route === SmsRoute::Corporate ? 'Corporate' : 'Promo',
            'cost' => formatNaira($s['cost_kobo']),
            'refundedAmount' => $s['refunded_kobo'] ? formatNaira($s['refunded_kobo']) : null,
            'checkingCount' => $s['checking'] ? number_format($s['checking']) : null,
            'reportUrl' => route('campaigns.report', $this->campaign),
        ]);
    }

    /**
     * Whole percentages that add up to 100, with anything above zero visible.
     *
     * @param  int[]  $counts
     * @return int[]
     */
    public static function shares(array $counts): array
    {
        $total = array_sum($counts);

        if ($total === 0) {
            return array_map(fn () => 0, $counts);
        }

        $shares = array_map(fn ($count) => $count ? max(1, (int) round($count / $total * 100)) : 0, $counts);
        $shares[array_search(max($shares), $shares, true)] += 100 - array_sum($shares);

        return $shares;
    }
}
