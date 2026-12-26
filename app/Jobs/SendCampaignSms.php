<?php

namespace App\Jobs;

use App\Enums\SmsBatchStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\WalletFrozenException;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\CampaignPausedLowBalance;
use App\Notifications\CampaignPausedSenderId;
use App\Services\AudienceService;
use App\Services\CampaignProgressService;
use App\Services\MessageRenderer;
use App\Services\Sms\SmsService;
use App\Services\Wallet\SmsBillingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Splits a campaign into provider batches: everyone who gets the same text
 * shares a batch, so a plain message goes out as one request and spintax as
 * one request per variation. Sending is left to SubmitSmsBatch.
 */
class SendCampaignSms implements ShouldQueue
{
    use Queueable;

    private const CHUNK = 500;

    /** Recipients planned per run; more are picked up by a follow-up job. */
    private const PER_RUN = 2000;

    public int $timeout = 55;

    /** @var array<string, SmsBatch> open batches by message hash */
    private array $open = [];

    public function __construct(public Campaign $campaign)
    {
        $this->onQueue('sms-campaigns');
    }

    public function handle(MessageRenderer $renderer, SmsService $sms, CampaignProgressService $progress, SmsBillingService $billing): void
    {
        // The scheduler, a resume and a queue retry can all start the same
        // campaign; planning it twice at once would message people twice.
        $lock = Cache::lock("plan-campaign-{$this->campaign->id}", 90);

        if (! $lock->get()) {
            return;
        }

        try {
            $finished = $this->plan($renderer, $sms, $billing);
        } finally {
            $lock->release();
        }

        if (! $finished) {
            self::dispatch($this->campaign);

            return;
        }

        $this->campaign->smsBatches()
            ->where('status', SmsBatchStatus::Queued->value)
            ->eachById(fn (SmsBatch $batch) => SubmitSmsBatch::dispatch($batch));

        $progress->refresh($this->campaign);
    }

    private function plan(MessageRenderer $renderer, SmsService $sms, SmsBillingService $billing): bool
    {
        $this->campaign->refresh();

        if (! in_array($this->campaign->status, ['processing', 'scheduled'], true)) {
            return true;
        }

        if (User::isFrozen($this->campaign->user_id)) {
            $this->campaign->update(['status' => 'paused']);

            return true;
        }

        if ($this->campaign->status !== 'processing') {
            $this->campaign->update(['status' => 'processing']);
        }

        if ($this->campaign->planned_at) {
            return true;
        }

        // Approval can be taken back while a campaign waits for its time.
        if (! SenderId::allows($this->campaign->user_id, $this->campaign->sender_id, $this->campaign->route)) {
            $this->undoPlan($billing);
            $this->campaign->update(['status' => 'paused']);
            Log::warning("Campaign {$this->campaign->id} not started: its sender ID is not approved.");
            $this->campaign->user->notify(new CampaignPausedSenderId($this->campaign));

            return true;
        }

        try {
            $billing->holdCampaign($this->campaign);
        } catch (InsufficientBalanceException $e) {
            $this->block($e);

            return true;
        } catch (WalletFrozenException) {
            $this->campaign->update(['status' => 'paused']);

            return true;
        }

        $provider = $sms->resolveProvider($this->campaign->route);
        $limit = $provider->maxBatchSize($this->campaign->route);

        for ($planned = 0; $planned < self::PER_RUN; $planned += self::CHUNK) {
            $recipients = $this->nextRecipients();

            if ($recipients->isEmpty()) {
                try {
                    DB::transaction(function () use ($billing) {
                        $billing->reconcileCampaign($this->campaign);
                        $this->campaign->update([
                            'planned_at' => now(),
                            'total_recipients' => $this->campaign->logs()->count(),
                        ]);
                    });
                } catch (InsufficientBalanceException $e) {
                    $this->undoPlan($billing);
                    $this->block($e);
                } catch (WalletFrozenException) {
                    $this->undoPlan($billing);
                    $this->campaign->update(['status' => 'paused']);
                }

                return true;
            }

            DB::transaction(fn () => $this->assign($recipients, $renderer, $provider->name(), $limit));
        }

        return false;
    }

    /**
     * Nothing has been sent. The campaign waits until its owner tops up and
     * sends it again.
     */
    private function block(InsufficientBalanceException $e): void
    {
        Log::info("Campaign {$this->campaign->id} not started: {$e->getMessage()}");

        $this->campaign->update(['status' => 'paused']);
        $this->campaign->user->notify(new CampaignPausedLowBalance($this->campaign));
    }

    /**
     * Drop unsent messages and return the hold, so a later attempt starts
     * from a fresh quote.
     */
    private function undoPlan(SmsBillingService $billing): void
    {
        DB::transaction(function () use ($billing) {
            $this->campaign->refresh();
            $this->campaign->logs()->where('status', 'pending')->delete();
            $this->campaign->smsBatches()->where('status', SmsBatchStatus::Queued->value)->delete();
            $billing->reconcileCampaign($this->campaign);
            $this->campaign->update(['held_kobo' => null, 'price_per_page_kobo' => null]);
        });
    }

    /**
     * Recipients that have no log yet.
     *
     * @return Collection<int, array{phone_number: string, subscriber: Subscriber|null, text?: string}>
     */
    private function nextRecipients(): Collection
    {
        if ($this->campaign->recipient_type === 'resend') {
            $done = $this->campaign->logs()->pluck('phone_number')->all();
            $left = array_values(array_diff($this->campaign->phone_numbers ?? [], $done));

            return AudienceService::resent($this->campaign->user_id, $this->campaign->resend_of_id, array_slice($left, 0, self::CHUNK))
                ->with('subscriber')
                ->get()
                ->map(fn (CampaignLog $log) => ['phone_number' => $log->phone_number, 'subscriber' => $log->subscriber, 'text' => $log->message_sent]);
        }

        if ($this->campaign->recipient_type === 'manual') {
            $done = $this->campaign->logs()->pluck('phone_number')->all();

            return collect(array_diff(array_unique($this->campaign->phone_numbers ?? []), $done))
                ->take(self::CHUNK)
                ->map(fn ($number) => ['phone_number' => $number, 'subscriber' => null])
                ->values();
        }

        return AudienceService::contacts($this->campaign->user_id, $this->campaign->recipient_type, $this->campaign->tag_ids)
            ->whereDoesntHave('campaignLogs', fn ($q) => $q->where('campaign_id', $this->campaign->id))
            ->orderBy('id')
            ->limit(self::CHUNK)
            ->get()
            ->map(fn (Subscriber $s) => ['phone_number' => $s->phone_number, 'subscriber' => $s]);
    }

    private function assign(Collection $recipients, MessageRenderer $renderer, string $provider, int $limit): void
    {
        // The same person can be saved as 0801... and 234801...
        $variants = $recipients->pluck('phone_number')
            ->flatMap(fn ($n) => [$n, formatPhoneNumber($n), formatPhoneNumber($n, false), '+'.formatPhoneNumber($n, false)])
            ->unique();
        $seen = $this->campaign->logs()->whereIn('phone_number', $variants)->pluck('phone_number')
            ->mapWithKeys(fn ($n) => [formatPhoneNumber($n, false) => true])
            ->all();

        $rows = [];
        $counts = [];
        $versions = $this->campaign->versions ?: [];
        $template = $this->campaign->spintax_message ?: $this->campaign->message;

        // Shared out evenly, in random order.
        $deck = $versions ? $recipients->keys()->map(fn ($i) => $i % count($versions))->shuffle() : null;

        foreach ($recipients as $recipient) {
            $msisdn = formatPhoneNumber($recipient['phone_number'], false);
            $version = $deck?->pop();
            // A resend repeats word for word what the person missed.
            $message = $recipient['text'] ?? $renderer->render($version === null ? $template : $versions[$version], $recipient['subscriber']);

            $error = match (true) {
                ! preg_match('/^234[789][01]\d{8}$/', $msisdn) => 'Invalid phone number',
                isset($seen[$msisdn]) => 'Duplicate number in this campaign',
                default => null,
            };

            $batch = null;

            if ($error === null) {
                $seen[$msisdn] = true;
                $batch = $this->batchFor($message, $provider, $limit, $counts);
            }

            $pages = (int) determineNumberOfSms(1, $message);

            $rows[] = [
                'user_id' => $this->campaign->user_id,
                'campaign_id' => $this->campaign->id,
                'sms_batch_id' => $batch?->id,
                'subscriber_id' => $recipient['subscriber']?->id,
                'phone_number' => $recipient['phone_number'],
                'message_sent' => $message,
                'version' => $version,
                'message_parts' => $pages,
                'price_kobo' => $error ? 0 : $pages * $this->campaign->price_per_page_kobo,
                'billing_status' => $error ? null : SmsBillingService::HELD,
                'status' => $error ? 'failed' : 'pending',
                'error_message' => $error,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            CampaignLog::insert($chunk);
        }

        foreach ($counts as $id => $added) {
            SmsBatch::whereKey($id)->increment('recipient_count', $added);
        }
    }

    private function batchFor(string $message, string $provider, int $limit, array &$counts): SmsBatch
    {
        $key = md5($message);
        $batch = $this->open[$key] ?? null;

        if (! $batch || $batch->recipient_count >= $limit) {
            $batch = $this->campaign->smsBatches()->create([
                'source' => 'campaign',
                'user_id' => $this->campaign->user_id,
                'route' => $this->campaign->route,
                'provider' => $provider,
                'sender_id' => $this->campaign->sender_id ?? SenderId::shared(),
                'message' => $message,
                'message_parts' => (int) determineNumberOfSms(1, $message),
                'status' => SmsBatchStatus::Queued,
                'recipient_count' => 0,
            ]);
            $this->open[$key] = $batch;
        }

        $batch->recipient_count++;
        $counts[$batch->id] = ($counts[$batch->id] ?? 0) + 1;

        return $batch;
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Campaign {$this->campaign->id} job failed: {$exception->getMessage()}");
        $this->campaign->update(['status' => 'paused']);
    }
}
