<?php

namespace App\Jobs;

use App\Enums\SmsBatchStatus;
use App\Enums\SmsRoute;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\User;
use App\Services\CampaignProgressService;
use App\Services\Sms\DeliveryTracker;
use App\Services\Sms\Dto\SmsDeliveryResult;
use App\Services\Sms\SmsService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SubmitSmsBatch implements ShouldQueue
{
    use Queueable;

    // One attempt per job: a rerun could send the batch a second time. Safe
    // retries are scheduled explicitly below.
    public int $tries = 1;

    public int $timeout = 50;

    public function __construct(public SmsBatch $batch)
    {
        // A big campaign must not hold up someone's login code.
        $this->onQueue(match (true) {
            ! $batch->isFromApi() => 'sms-campaigns',
            $batch->route === SmsRoute::Corporate => 'sms-urgent',
            default => 'sms-api',
        });
    }

    public function handle(SmsService $sms, DeliveryTracker $tracker, CampaignProgressService $progress): void
    {
        $campaign = $this->batch->campaign;

        // The campaign's full cost is held before its batches are released.
        if ($campaign && ($campaign->status !== 'processing' || ! $campaign->planned_at)) {
            return;
        }

        // Its batches wait here, and go out if the campaign is sent again.
        if ($campaign && User::isFrozen($campaign->user_id)) {
            $campaign->update(['status' => 'paused']);

            return;
        }

        if (! $this->batch->claim(SmsBatchStatus::Queued, [
            'status' => SmsBatchStatus::Submitting->value,
            'submitted_at' => now(),
            'next_action_at' => null,
        ])) {
            return;
        }

        if ($reason = $this->refusal()) {
            $tracker->failed($this->batch, $reason);

            if ($campaign) {
                $progress->refresh($campaign);
            }

            return;
        }

        $this->batch->update(['submit_attempts' => $this->batch->submit_attempts + 1]);

        $result = $this->send($sms);

        match (true) {
            $result->success => $this->accepted($tracker, $result),
            $result->uncertain => $this->uncertain($result->error),
            default => $this->notAccepted($tracker, $result),
        };

        if ($campaign) {
            $progress->refresh($campaign);
        }
    }

    /** Things that can change while a batch waits for morning, or to be tried again. */
    private function refusal(): ?string
    {
        if ($this->batch->is_test) {
            return null;
        }

        return match (true) {
            ! SenderId::allows($this->batch->user_id, $this->batch->sender_id, $this->batch->route) => 'The sender ID is not approved any more.',
            ! $this->batch->isFromApi() => null,
            User::isFrozen($this->batch->user_id) => 'The wallet was put on hold before this was sent.',
            User::whereKey($this->batch->user_id)->whereNotNull('api_disabled_at')->exists() => 'The API was switched off before this was sent.',
            default => null,
        };
    }

    private function send(SmsService $sms): SmsDeliveryResult
    {
        try {
            $provider = $sms->provider($this->batch->is_test ? 'fake' : $this->batch->provider);
        } catch (\InvalidArgumentException $e) {
            // Nothing left the building, so this is safe to try again.
            return SmsDeliveryResult::failure($e->getMessage(), retryable: true);
        }

        $numbers = $this->batch->logs()->where('status', 'pending')->orderBy('id')->pluck('phone_number')
            ->map(fn ($number) => formatPhoneNumber($number, false))
            ->all();

        return $provider->send($numbers, $this->batch->message, $this->batch->sender_id, $this->batch->route);
    }

    private function accepted(DeliveryTracker $tracker, SmsDeliveryResult $result): void
    {
        $tracker->accepted($this->batch, $result);

        TrackSmsBatch::dispatch($this->batch)->delay($this->batch->next_action_at);
    }

    private function notAccepted(DeliveryTracker $tracker, SmsDeliveryResult $result): void
    {
        $retryAt = now()->addMinutes(2 ** $this->batch->submit_attempts);

        if ($result->retryable && $this->mayRetry()) {
            $this->batch->update([
                'status' => SmsBatchStatus::Queued,
                'next_action_at' => $retryAt,
                'error_message' => $result->error,
            ]);
            self::dispatch($this->batch)->delay($retryAt);

            return;
        }

        $tracker->failed($this->batch, $result->error);
    }

    private function mayRetry(): bool
    {
        if ($this->batch->campaign_id) {
            return $this->batch->submit_attempts < config('sms.max_submit_attempts');
        }

        // A single SMS is answered on the spot, and a login code is no use
        // minutes later. The waits are 2, 4 and 8 minutes.
        return $this->batch->isFromApi() && $this->batch->route === SmsRoute::Promotional
            && 2 ** ($this->batch->submit_attempts + 1) - 2 <= config('api.retry_promotional_minutes');
    }

    private function uncertain(?string $error): void
    {
        Log::warning('SMS batch outcome unknown; checking before any retry', ['batch_id' => $this->batch->id]);

        $this->batch->update([
            'status' => SmsBatchStatus::Uncertain,
            'next_action_at' => now()->addMinute(),
            'error_message' => $error,
        ]);

        TrackSmsBatch::dispatch($this->batch)->delay($this->batch->next_action_at);
    }

    /**
     * The worker died part-way, so we cannot know whether the batch went out.
     */
    public function failed(?\Throwable $exception): void
    {
        if ($this->batch->refresh()->status === SmsBatchStatus::Submitting) {
            $this->uncertain($exception?->getMessage());
        }
    }
}
