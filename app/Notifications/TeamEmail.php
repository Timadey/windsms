<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/** An email to the windsms team instead of a customer. */
abstract class TeamEmail extends BrandedEmail implements ShouldQueue
{
    public static function toTeam(self $email): void
    {
        $address = config('mail.admin_address');

        if (! $address) {
            Log::warning(class_basename($email).' was not emailed: ADMIN_NOTIFY_EMAIL is not set.');

            return;
        }

        Notification::route('mail', $address)->notify($email);
    }
}
