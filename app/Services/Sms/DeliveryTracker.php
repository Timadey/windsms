<?php

namespace App\Services\Sms;

use App\Enums\DeliveryStatus;
use App\Enums\SmsBatchStatus;
use App\Models\CampaignLog;
use App\Models\SmsBatch;
use App\Services\CampaignProgressService;
use App\Services\Sms\Dto\RecipientReport;
use App\Services\Sms\Dto\SmsDeliveryResult;
use App\Services\Wallet\SmsBillingService;
use Illuminate\Support\Facades\DB;

/**
 * Records delivery reports, whether we asked for them or they were pushed.
 */
class DeliveryTracker
{
    public function __construct(
        private CampaignProgressService $progress,
        private SmsBillingService $billing,
    ) {}

    /**
     * The provider has taken the batch.
     */
    public function accepted(SmsBatch $batch, SmsDeliveryResult $result): void
    {
        DB::transaction(function () use ($batch, $result) {
            $batch->update([
                'status' => SmsBatchStatus::Submitted,
                'provider_batch_id' => $result->batchId,
                'provider_cost_kobo' => $result->costKobo(),
                'next_action_at' => now()->addSeconds(config('sms.poll_schedule')[0]),
                'error_message' => null,
            ]);

            if ($result->messageIds) {
                foreach ($batch->logs()->where('status', 'pending')->get() as $log) {
                    $log->update(['provider_message_id' => $result->messageIds[formatPhoneNumber($log->phone_number, false)] ?? null]);
                }
            }

            $batch->logs()->where('status', 'pending')->update(['status' => 'sent', 'sent_at' => now(), 'error_message' => null]);
        });
    }

    /**
     * The provider will not send the batch; everyone in it is refunded.
     */
    public function failed(SmsBatch $batch, ?string $error): void
    {
        DB::transaction(function () use ($batch, $error) {
            $batch->update([
                'status' => SmsBatchStatus::Failed,
                'completed_at' => now(),
                'next_action_at' => null,
                'error_message' => $error,
            ]);
            $batch->logs()->where('status', 'pending')->update(['status' => 'failed', 'error_message' => $error]);
            $this->billing->settle($batch);
        });
    }

    /**
     * @param  array<int, RecipientReport>  $reports
     */
    public function record(SmsBatch $batch, array $reports): void
    {
        $waiting = $batch->logs()
            ->where('status', 'sent')
            ->whereNull('delivery_status')
            ->get()
            ->keyBy(fn (CampaignLog $log) => formatPhoneNumber($log->phone_number, false));

        foreach ($reports as $report) {
            $log = $waiting->get(formatPhoneNumber($report->phoneNumber, false));

            if ($log) {
                $this->apply($log, $report);
            }
        }

        $this->finishIfDone($batch);
    }

    /**
     * Stop waiting for a batch and mark whatever is left as unconfirmed.
     */
    public function giveUp(SmsBatch $batch): void
    {
        $batch->logs()->where('status', 'sent')->whereNull('delivery_status')
            ->update(['delivery_status' => DeliveryStatus::Unconfirmed->value]);

        $this->finishIfDone($batch);
    }

    private function apply(CampaignLog $log, RecipientReport $report): void
    {
        $changes = array_filter([
            'delivery_status' => $report->status?->value,
            'provider_status' => $report->providerStatus,
            'provider_message_id' => $report->messageId,
        ], fn ($value) => $value !== null);

        if ($report->status === DeliveryStatus::Delivered) {
            $changes['delivered_at'] = now();
        }

        $log->update($changes);
    }

    private function finishIfDone(SmsBatch $batch): void
    {
        $this->billing->settle($batch);

        if (! $batch->logs()->where('status', 'sent')->whereNull('delivery_status')->exists()) {
            $batch->update([
                'status' => SmsBatchStatus::Completed,
                'completed_at' => now(),
                'next_action_at' => null,
            ]);
        }

        if ($batch->campaign) {
            $this->progress->refresh($batch->campaign);
        }
    }
}
