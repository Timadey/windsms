<?php

namespace App\Interfaces;

use App\Models\SmsBatch;
use App\Services\Sms\Dto\RecipientReport;

interface TracksSmsBatches
{
    /**
     * Delivery reports currently known for a batch.
     *
     * @return array<int, RecipientReport>
     *
     * @throws \Exception when the provider cannot be reached
     */
    public function reports(string $providerBatchId): array;

    /**
     * What the provider charged for the batch, or null if not known yet.
     */
    public function batchCharge(string $providerBatchId): ?float;

    /**
     * Look for a batch whose submission outcome we never learned.
     *
     * @return string|null the provider's batch ID, or null when it is not there
     *
     * @throws \Exception when the provider cannot be reached
     */
    public function findBatch(SmsBatch $batch): ?string;
}
