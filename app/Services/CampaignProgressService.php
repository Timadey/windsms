<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\SmsBatchStatus;
use App\Models\Campaign;
use App\Models\CampaignLog;
use Illuminate\Support\Facades\Log;

/**
 * Keeps a campaign's counters and status in line with its messages.
 */
class CampaignProgressService
{
    public function refresh(Campaign $campaign): void
    {
        // Counted from the logs each time: increments drift when jobs retry.
        $counts = CampaignLog::where('campaign_id', $campaign->id)
            ->selectRaw('status, delivery_status, billing_status, COUNT(*) as total, SUM(price_kobo) as kobo')
            ->groupBy('status', 'delivery_status', 'billing_status')
            ->toBase()
            ->get();

        $campaign->update([
            'sent_count' => $counts->where('status', 'sent')->sum('total'),
            'failed_count' => $counts->where('status', 'failed')->sum('total'),
            'pending_count' => $counts->where('status', 'pending')->sum('total'),
            'delivered_count' => $counts->where('delivery_status', DeliveryStatus::Delivered->value)->sum('total'),
            'undelivered_count' => $counts->where('delivery_status', DeliveryStatus::Undelivered->value)->sum('total'),
            'cost_kobo' => $counts->whereIn('billing_status', ['held', 'charged'])->sum('kobo'),
            'refunded_kobo' => $counts->where('billing_status', 'refunded')->sum('kobo'),
        ]);

        $this->completeIfDone($campaign);
    }

    /**
     * A campaign is complete once the provider has answered for every batch.
     * Delivery figures keep updating after that.
     */
    private function completeIfDone(Campaign $campaign): void
    {
        $unsettled = $campaign->smsBatches()
            ->whereIn('status', array_column(SmsBatchStatus::unsettled(), 'value'))
            ->exists();

        if ($unsettled) {
            return;
        }

        // Conditional update, so only one worker schedules the next run.
        $completed = Campaign::whereKey($campaign->id)
            ->where('status', 'processing')
            ->whereNotNull('planned_at')
            ->update(['status' => 'completed', 'completed_at' => now()]) === 1;

        if ($completed) {
            $campaign->refresh();
            Log::info("Campaign {$campaign->id} completed. Sent: {$campaign->sent_count}, Failed: {$campaign->failed_count}");

            if ($campaign->is_recurring) {
                $this->scheduleNextRecurrence($campaign);
            }
        }
    }

    private function scheduleNextRecurrence(Campaign $campaign): void
    {
        if ($campaign->recurrence_end_date && now()->isAfter($campaign->recurrence_end_date)) {
            Log::info("Campaign {$campaign->id} has reached its end date.");

            return;
        }

        $nextRunAt = $this->nextRun($campaign, now());

        if (! $nextRunAt) {
            Log::error("Failed to calculate next run time for campaign {$campaign->id}");

            return;
        }

        $next = Campaign::create([
            ...$campaign->only([
                'user_id', 'name', 'message', 'spintax_message', 'versions', 'sender_id', 'route', 'recipient_type',
                'tag_ids', 'phone_numbers', 'total_recipients', 'is_recurring',
                'recurrence_type', 'recurrence_interval', 'recurrence_end_date',
            ]),
            'dispatch_at' => $nextRunAt,
            'status' => 'scheduled',
            'next_run_at' => $this->nextRun($campaign, $nextRunAt),
        ]);

        $campaign->update(['last_run_at' => now(), 'next_run_at' => $nextRunAt]);

        Log::info("Scheduled next occurrence as campaign {$next->id} at {$nextRunAt}");
    }

    private function nextRun(Campaign $campaign, \DateTimeInterface $from): ?\Carbon\Carbon
    {
        $from = \Carbon\Carbon::instance($from);

        return match ($campaign->recurrence_type) {
            'daily' => $from->addDay(),
            'weekly' => $from->addWeek(),
            'monthly' => $from->addMonth(),
            'custom' => $from->addDays($campaign->recurrence_interval ?? 1),
            default => null,
        };
    }
}
