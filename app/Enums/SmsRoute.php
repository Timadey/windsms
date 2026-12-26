<?php

namespace App\Enums;

enum SmsRoute: string
{
    /** Marketing and general messages. Not delivered to DND numbers. */
    case Promotional = 'promotional';

    /** OTPs, alerts and other transactional messages. Delivers to DND numbers. */
    case Corporate = 'corporate';

    /** What customers call it. Keep the same as resources/js/lib/routes.js. */
    public function label(): string
    {
        return match ($this) {
            self::Promotional => 'Offers and news',
            self::Corporate => 'Important updates',
        };
    }
}
