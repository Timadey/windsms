<?php

namespace App\Jobs;

use App\Enums\SmsBatchStatus;
use App\Interfaces\TracksSmsBatches;
use App\Models\SmsBatch;
use App\Services\CampaignProgressService;
use App\Services\Sms\DeliveryTracker;
use App\Services\Sms\Dto\SmsDeliveryResult;
use App\Services\Sms\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Asks the provider how a batch is going, then schedules the next check.
 */
class TrackSmsBatch implements ShouldQueue
{
    use Queueable;

    private const UNCERTAIN_CHECKS = 4;

    public int $tries = 1;

    public int $timeout = 50;

    public function __construct(public SmsBatch $batch)
    {
        $this->onQueue('sms-tracking');
    }

    public function handle(SmsService $sms, DeliveryTracker $tracker, CampaignProgressService $progress): void
    {
        $status = $this->batch->refresh()->status;

        if (! in_array($status, [SmsBatchStatus::Submitted, SmsBatchStatus::Uncertain], true)) {
            return;
        }

        // Push the due time forward to claim this check.
        if (! $this->batch->claim($status, ['next_action_at' => now()->addMinutes(2)])) {
            return;
        }

        $this->batch->update(['poll_attempts' => $this->batch->poll_attempts + 1]);

        try {
            $provider = $sms->provider($this->batch->is_test ? 'fake' : $this->batch->provider);
        } catch (\InvalidArgumentException $e) {
            Log::warning('Cannot track SMS batch', ['batch_id' => $this->batch->id, 'error' => $e->getMessage()]);
            $this->batch->update(['next_action_at' => now()->addHour()]);

            return;
        }

        $status === SmsBatchStatus::Uncertain
            ? $this->resolveUncertain($provider instanceof TracksSmsBatches ? $provider : null, $tracker, $progress)
            : $this->checkDelivery($provider instanceof TracksSmsBatches ? $provider : null, $provider->pushesReports(), $tracker);
    }

    private function checkDelivery(?TracksSmsBatches $provider, bool $pushesReports, DeliveryTracker $tracker): void
    {
        $canPoll = $provider && $this->batch->provider_batch_id;
        $deadline = $this->batch->submitted_at->copy()->addHours(config('sms.tracking_window_hours'));

        if ($canPoll) {
            try {
                $tracker->record($this->batch, $provider->reports($this->batch->provider_batch_id));

                if ($this->batch->provider_cost_kobo === null) {
                    $cost = new SmsDeliveryResult(success: true, creditsCharged: $provider->batchCharge($this->batch->provider_batch_id));
                    $this->batch->update(['provider_cost_kobo' => $cost->costKobo()]);
                }
            } catch (\Exception $e) {
                Log::warning('Delivery check failed', ['batch_id' => $this->batch->id, 'error' => $e->getMessage()]);
            }
        }

        if ($this->batch->refresh()->status !== SmsBatchStatus::Submitted) {
            return;
        }

        // Without polling or a webhook there is nothing to wait for.
        if ((! $canPoll && ! $pushesReports) || now()->greaterThanOrEqualTo($deadline)) {
            $tracker->giveUp($this->batch);

            return;
        }

        $this->checkAgainAt($canPoll ? now()->addSeconds($this->interval())->min($deadline) : $deadline);
    }

    /**
     * Find out whether a batch with no answer reached the provider. It is
     * never resent: a missed message is better than texting people twice.
     */
    private function resolveUncertain(?TracksSmsBatches $provider, DeliveryTracker $tracker, CampaignProgressService $progress): void
    {
        $foundId = null;

        try {
            $foundId = $provider?->findBatch($this->batch);
            $charge = $foundId ? $provider->batchCharge($foundId) : null;
        } catch (\Exception $e) {
            Log::warning('Could not look up SMS batch', ['batch_id' => $this->batch->id, 'error' => $e->getMessage()]);
        }

        if ($foundId) {
            $tracker->accepted($this->batch, new SmsDeliveryResult(success: true, batchId: $foundId, creditsCharged: $charge ?? null));
            $this->batch->update(['poll_attempts' => 0]);
            $this->checkAgainAt(now()->addSeconds($this->interval()));
        } elseif ($provider && $this->batch->poll_attempts < self::UNCERTAIN_CHECKS) {
            $this->checkAgainAt(now()->addMinutes($this->batch->poll_attempts * 2));

            return;
        } else {
            $tracker->failed($this->batch, 'The provider did not confirm this message. It was not resent, to avoid sending it twice.');
        }

        if ($this->batch->campaign) {
            $progress->refresh($this->batch->campaign);
        }
    }

    private function interval(): int
    {
        $schedule = config('sms.poll_schedule');

        return $schedule[min($this->batch->poll_attempts, count($schedule) - 1)];
    }

    private function checkAgainAt(\DateTimeInterface $at): void
    {
        $this->batch->update(['next_action_at' => $at]);

        self::dispatch($this->batch)->delay($at);
    }
}
