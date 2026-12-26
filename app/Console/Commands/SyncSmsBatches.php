<?php

namespace App\Console\Commands;

use App\Enums\SmsBatchStatus;
use App\Jobs\SubmitSmsBatch;
use App\Jobs\TrackSmsBatch;
use App\Models\SmsBatch;
use Illuminate\Console\Command;

/**
 * Safety net: jobs reschedule themselves, but a cleared queue or a killed
 * worker would otherwise leave batches stuck.
 */
class SyncSmsBatches extends Command
{
    protected $signature = 'sms:sync-batches';

    protected $description = 'Pick up SMS batches whose jobs were lost';

    public function handle(): int
    {
        // A submission takes under a minute, so an older one has died.
        SmsBatch::withTests()->where('status', SmsBatchStatus::Submitting->value)
            ->where('submitted_at', '<=', now()->subMinutes(5))
            ->update(['status' => SmsBatchStatus::Uncertain->value, 'next_action_at' => now()]);

        $overdue = now()->subMinutes(3);
        $count = 0;

        SmsBatch::withTests()->whereIn('status', [SmsBatchStatus::Submitted->value, SmsBatchStatus::Uncertain->value])
            ->where(fn ($q) => $q->where('next_action_at', '<=', $overdue)
                ->orWhere(fn ($q) => $q->where('status', SmsBatchStatus::Uncertain->value)->where('next_action_at', '<=', now())))
            ->eachById(function (SmsBatch $batch) use (&$count) {
                TrackSmsBatch::dispatch($batch);
                $count++;
            });

        SmsBatch::withTests()->where('status', SmsBatchStatus::Queued->value)
            ->whereRaw('COALESCE(next_action_at, updated_at) <= ?', [$overdue])
            ->where(fn ($q) => $q->where('source', SmsBatch::FROM_API)
                ->orWhereHas('campaign', fn ($q) => $q->where('status', 'processing')->whereNotNull('planned_at')))
            ->eachById(function (SmsBatch $batch) use (&$count) {
                SubmitSmsBatch::dispatch($batch);
                $count++;
            });

        $this->info("Picked up {$count} batch(es).");

        return self::SUCCESS;
    }
}
