<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Delivered = 'delivered';
    case Undelivered = 'undelivered';

    /** The provider never gave us a definite answer. */
    case Unconfirmed = 'unconfirmed';

    /**
     * Interpret a provider's status text. Returns null while it is not final.
     */
    public static function fromProvider(?string $status): ?self
    {
        $status = strtolower((string) $status);

        // Negative wording first: "undelivered" also contains "delivered".
        foreach (['undeliv', 'not deliv', 'non deliv', 'reject', 'expired', 'fail', 'dnd', 'blocked'] as $word) {
            if (str_contains($status, $word)) {
                return self::Undelivered;
            }
        }

        return str_contains($status, 'delivrd') || str_contains($status, 'delivered')
            ? self::Delivered
            : null;
    }
}
