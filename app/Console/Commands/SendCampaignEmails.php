<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Notifications\CampaignDeliveryReport;
use App\Notifications\FailedMessagesRefunded;
use App\Services\CampaignReportService;
use App\Services\Wallet\SmsBillingService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * At most two emails per campaign: how it went, a few hours after sending,
 * and the money that came back after that.
 */
class SendCampaignEmails extends Command
{
    private const REPORT_AFTER_HOURS = 6;

    protected $signature = 'campaigns:send-emails';

    protected $description = 'Email delivery reports and refunds to campaign owners';

    public function handle(CampaignReportService $reports): int
    {
        // Repeating campaigns would send a report for every run.
        Campaign::where('status', 'completed')->whereNull('report_emailed_at')
            ->where('is_recurring', false)->where('sent_count', '>', 0)
            ->where('completed_at', '<=', now()->subHours(self::REPORT_AFTER_HOURS))
            ->with('user')
            ->eachById(fn (Campaign $campaign) => $this->report($campaign, $reports->summary($campaign)));

        // Once nothing is held any more, every refund there will be is in.
        Campaign::where('status', 'completed')->whereNull('refunds_emailed_at')
            ->where(fn (Builder $q) => $q->whereNotNull('report_emailed_at')->orWhere('is_recurring', true)->orWhere('sent_count', 0))
            ->whereDoesntHave('logs', fn (Builder $q) => $q->where('billing_status', SmsBillingService::HELD))
            ->with('user')
            ->eachById(fn (Campaign $campaign) => $this->refunds($campaign, $reports->summary($campaign)));

        return self::SUCCESS;
    }

    private function report(Campaign $campaign, array $summary): void
    {
        $first = $this->claim($campaign, 'report_emailed_at', [
            'report_refunded_count' => $summary['refunded'],
            'report_refunded_kobo' => $summary['refunded_kobo'],
        ]);

        if ($first) {
            $campaign->user->notify(new CampaignDeliveryReport($campaign, $summary));
        }
    }

    /** Only what the report has not mentioned. */
    private function refunds(Campaign $campaign, array $summary): void
    {
        $kobo = $summary['refunded_kobo'] - $campaign->report_refunded_kobo;

        if ($this->claim($campaign, 'refunds_emailed_at') && $kobo > 0) {
            $campaign->user->notify(new FailedMessagesRefunded($campaign, $summary['refunded'] - $campaign->report_refunded_count, $kobo));
        }
    }

    /** Marked before sending, so nobody is emailed twice. */
    private function claim(Campaign $campaign, string $column, array $also = []): bool
    {
        return Campaign::whereKey($campaign->id)->whereNull($column)->update([$column => now()] + $also) === 1;
    }
}
