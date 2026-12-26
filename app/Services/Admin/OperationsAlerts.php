<?php

namespace App\Services\Admin;

use App\Notifications\OperationsAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/** Emails the team about urgent problems, without repeating itself. */
class OperationsAlerts
{
    private const REMIND_AFTER_HOURS = 12;

    public function __construct(private HealthService $health) {}

    /** The scheduler cannot report that it has stopped itself, so the worker does. */
    public function checkScheduler(): void
    {
        $this->send(collect($this->health->issues())->where('key', 'stopped:'.Signals::SCHEDULER)->all());
    }

    public function checkEverything(): void
    {
        $this->send($this->health->issues());
    }

    private function send(array $issues): void
    {
        $address = config('mail.admin_address');

        // A copy on someone's computer has nothing running worth waking up for.
        if (! $address || ! app()->isProduction()) {
            return;
        }

        $new = collect($issues)->where('email', true)
            ->filter(fn ($issue) => Cache::add(self::key($issue), true, now()->addHours(self::REMIND_AFTER_HOURS)))
            ->values();

        if ($new->isEmpty()) {
            return;
        }

        try {
            // Not queued: the worker may be what has stopped.
            Notification::route('mail', $address)->notifyNow(new OperationsAlert($new->all()));
        } catch (\Throwable $e) {
            $new->each(fn ($issue) => Cache::forget(self::key($issue)));
            report($e);
        }
    }

    private static function key(array $issue): string
    {
        return 'operations:alerted:'.md5($issue['key']);
    }
}
