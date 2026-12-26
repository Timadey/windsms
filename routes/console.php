<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sms:sync-batches')->everyMinute()->withoutOverlapping()->name('sms:sync-batches');
Schedule::command('sms:ping')->everyThirtySeconds()->withoutOverlapping()->name('sms:ping');
Schedule::command('campaigns:process-recurring')->everyMinute()->withoutOverlapping()->name('campaigns:process-recurring');
Schedule::command('campaigns:send-emails')->everyTenMinutes()->withoutOverlapping()->name('campaigns:send-emails');
Schedule::command('transactions:mark-abandoned')->hourly()->name('transactions:mark-abandoned');
Schedule::command('sms:check-supplier-costs')->hourly()->withoutOverlapping()->name('sms:check-supplier-costs');
// Short lock: one left behind by a restart must not silence the alarm for a day.
Schedule::command('operations:check')->everyFiveMinutes()->withoutOverlapping(10)->name('operations:check');
Schedule::command('api:tidy')->everyMinute()->withoutOverlapping(10)->name('api:tidy');
Schedule::command('api:tidy --old')->hourly()->withoutOverlapping(60)->name('api:tidy-old');
