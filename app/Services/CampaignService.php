<?php

namespace App\Services;

use App\Enums\SmsRoute;
use App\Exceptions\InsufficientBalanceException;
use App\Jobs\SendCampaignSms;
use App\Models\Campaign;
use App\Models\User;
use App\Services\Wallet\CampaignQuoteService;
use App\Services\Wallet\SmsBillingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CampaignService
{
    public function __construct(
        private CampaignQuoteService $quotes,
        private SmsBillingService $billing,
    ) {}

    /**
     * Create a new campaign
     */
    public function createCampaign(array $data, User $user): Campaign
    {
        $route = SmsRoute::from($data['route'] ?? SmsRoute::Promotional->value);

        $quote = $this->quotes->quote($user, $data);

        if ($quote['recipients'] === 0) {
            throw new \Exception('Please provide at least one valid recipient.');
        }

        // Scheduled campaigns are checked again, and paid for, when they start.
        if ($user->fresh()->wallet_balance_kobo < $quote['total_kobo']) {
            throw new InsufficientBalanceException($quote['total_kobo'], $user->fresh()->wallet_balance_kobo);
        }

        // Get valid dispatch time
        $dispatchTime = $this->getValidDispatchTime($data);

        // Calculate next run for recurring campaigns
        $nextRunAt = null;
        if ($data['is_recurring'] ?? false) {
            $nextRunAt = $this->calculateNextRun(
                $dispatchTime,
                $data['recurrence_type'],
                $data['recurrence_interval'] ?? null
            );
        }

        // Determine status
        $status = $this->determineCampaignStatus($data, $dispatchTime);

        // Create the campaign and, if it starts now, hold its full cost. If the
        // money has gone in the meantime, neither happens.
        $campaign = DB::transaction(function () use ($data, $user, $route, $dispatchTime, $status, $quote, $nextRunAt) {
            $campaign = Campaign::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'route' => $route,
                'message' => $data['message'],
                'sender_id' => $data['sender_id'] ?? 'Windnotes',
                'spintax_message' => $data['spintax_message'] ?? $data['message'],
                'recipient_type' => $data['recipient_type'],
                'tag_ids' => $data['recipient_type'] === 'tags' ? $data['tag_ids'] : null,
                'phone_numbers' => $data['recipient_type'] === 'manual' ? $data['phone_numbers'] : null,
                'dispatch_at' => $dispatchTime,
                'status' => $status,
                'total_recipients' => $quote['recipients'],
                'is_recurring' => $data['is_recurring'] ?? false,
                'recurrence_type' => $data['recurrence_type'] ?? null,
                'recurrence_interval' => $data['recurrence_interval'] ?? null,
                'recurrence_end_date' => $data['recurrence_end_date'] ?? null,
                'next_run_at' => $nextRunAt,
            ]);

            if ($status === 'processing') {
                $this->billing->holdCampaign($campaign);
            }

            return $campaign;
        });

        // Dispatch immediately if processing
        if ($status === 'processing') {
            SendCampaignSms::dispatch($campaign);
        }

        return $campaign;
    }

    /**
     * Get valid dispatch time enforcing 8am - 8pm WAT hours
     */
    public function getValidDispatchTime(array $data): Carbon
    {
        $timezone = 'Africa/Lagos';

        if ($data['dispatch_now'] ?? false || empty($data['dispatch_at'])) {
            $now = now($timezone);

            if ($this->isWithinAllowedHours($now)) {
                return $now;
            }

            return $this->getNextAllowedTime($now);
        }

        $dispatchAt = Carbon::parse($data['dispatch_at'], $timezone);

        if (! $this->isWithinAllowedHours($dispatchAt)) {
            return $this->getNextAllowedTime($dispatchAt);
        }

        return $dispatchAt;
    }

    /**
     * Check if time is within allowed hours (8am - 8pm WAT)
     */
    private function isWithinAllowedHours(Carbon $time): bool
    {
        $hour = $time->hour;

        return $hour >= 8 && $hour < 20;
    }

    /**
     * Get next allowed time (8:30am)
     */
    private function getNextAllowedTime(Carbon $time): Carbon
    {
        $nextTime = $time->copy();

        if ($nextTime->hour < 8) {
            $nextTime->setTime(8, 30, 0);
        } else {
            $nextTime->addDay()->setTime(8, 30, 0);
        }

        return $nextTime;
    }

    /**
     * Determine campaign status based on dispatch time
     */
    public function determineCampaignStatus(array $data, Carbon $dispatchTime): string
    {
        if (($data['dispatch_now'] ?? false) && $this->isWithinAllowedHours(now('Africa/Lagos'))) {
            return 'processing';
        }

        if ($dispatchTime->isNowOrPast()) {
            if ($this->isWithinAllowedHours($dispatchTime)) {
                return 'processing';
            }
        }

        return 'scheduled';
    }

    /**
     * Calculate next run time based on recurrence type
     */
    public function calculateNextRun(Carbon $baseTime, string $type, ?int $interval): ?Carbon
    {
        return match ($type) {
            'daily' => $baseTime->copy()->addDay(),
            'weekly' => $baseTime->copy()->addWeek(),
            'monthly' => $baseTime->copy()->addMonth(),
            'custom' => $baseTime->copy()->addDays($interval ?? 1),
            default => null,
        };
    }

    /**
     * Get success message for campaign creation
     */
    public function getSuccessMessage(array $data, string $status, Carbon $dispatchTime): string
    {
        $isRecurring = $data['is_recurring'] ?? false;
        $timezone = 'Africa/Lagos';

        $baseMessage = $isRecurring ? 'Recurring campaign created successfully.' : 'Campaign created successfully.';

        if ($status === 'scheduled') {
            $formattedTime = $dispatchTime->timezone($timezone)->format('M j, Y \a\t g:i A');
            $baseMessage .= " Scheduled for dispatch at {$formattedTime} WAT.";
        } elseif ($data['dispatch_now'] ?? false) {
            if (! $this->isWithinAllowedHours(now($timezone))) {
                $formattedTime = $dispatchTime->timezone($timezone)->format('M j, Y \a\t g:i A');
                $baseMessage .= " SMS can only be sent between 8:00 AM - 8:00 PM WAT. Scheduled for {$formattedTime} WAT.";
            }
        }

        return $baseMessage;
    }

    /**
     * Send a campaign that could not start, or did not finish.
     *
     * @throws InsufficientBalanceException
     */
    public function restartCampaign(Campaign $campaign): string
    {
        if (! in_array($campaign->status, ['paused', 'failed'])) {
            throw new \Exception('Only paused or failed campaigns can be restarted.');
        }

        $now = now('Africa/Lagos');

        if (! $this->isWithinAllowedHours($now)) {
            $quote = $campaign->held_kobo === null ? $this->quotes->quoteCampaign($campaign) : null;
            $balance = $campaign->user->fresh()->wallet_balance_kobo;

            if ($quote && $balance < $quote['total_kobo']) {
                throw new InsufficientBalanceException($quote['total_kobo'], $balance);
            }

            $next = $this->getNextAllowedTime($now);
            $campaign->update(['status' => 'scheduled', 'dispatch_at' => $next]);

            return 'SMS can only be sent between 8:00 AM - 8:00 PM WAT. Scheduled for '.$next->format('M j, Y \a\t g:i A').' WAT.';
        }

        $this->billing->holdCampaign($campaign);
        $campaign->update(['status' => 'processing']);
        SendCampaignSms::dispatch($campaign);

        return 'Your campaign is being sent.';
    }
}
