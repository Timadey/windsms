<?php

namespace App\Enums;

enum SmsBatchStatus: string
{
    /** Waiting to be sent to the provider. */
    case Queued = 'queued';

    /** Claimed by a worker; the provider request is in flight. */
    case Submitting = 'submitting';

    /** The request may or may not have reached the provider. Never resent blindly. */
    case Uncertain = 'uncertain';

    /** Accepted by the provider; delivery is being tracked. */
    case Submitted = 'submitted';

    /** Every recipient has a final delivery status, or tracking has ended. */
    case Completed = 'completed';

    /** Not accepted by the provider. */
    case Failed = 'failed';

    /**
     * Statuses in which we do not yet know whether the provider has the batch.
     *
     * @return array<int, self>
     */
    public static function unsettled(): array
    {
        return [self::Queued, self::Submitting, self::Uncertain];
    }
}
