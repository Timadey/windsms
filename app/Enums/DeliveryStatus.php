<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Delivered = 'delivered';
    case Undelivered = 'undelivered';

    /** The network reported a failure it may still recover from. */
    case Checking = 'checking';

    /** The provider never gave us a definite answer. */
    case Unconfirmed = 'unconfirmed';

    /**
     * Interpret a provider's status text. Returns null while there is no
     * news.
     */
    public static function fromProvider(?string $status): ?self
    {
        $status = strtolower((string) $status);

        // The first group that matches wins. Negative wording comes before
        // "delivered", because "undelivered" contains it.
        $groups = [
            [self::Checking, ['temporar', 'retry']],
            [self::Undelivered, ['undeliv', 'not deliv', 'non deliv', 'reject', 'expired', 'dnd', 'do not disturb', 'blocked']],
            [self::Checking, ['absent', 'switched off', 'phone off', 'unreachable', 'not reachable', 'memory']],
            [self::Undelivered, ['fail']],
        ];

        foreach ($groups as [$result, $words]) {
            if (str($status)->contains($words)) {
                return $result;
            }
        }

        return str_contains($status, 'delivrd') || str_contains($status, 'delivered')
            ? self::Delivered
            : null;
    }
}
