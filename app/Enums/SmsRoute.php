<?php

namespace App\Enums;

enum SmsRoute: string
{
    /** Marketing and general messages. Not delivered to DND numbers. */
    case Promotional = 'promotional';

    /** OTPs, alerts and other transactional messages. Delivers to DND numbers. */
    case Corporate = 'corporate';
}
