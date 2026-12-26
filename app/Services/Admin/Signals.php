<?php

namespace App\Services\Admin;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Small notes the parts of the app leave for the admin overview: who is still
 * running, what the suppliers' balances were, whether the AI mixer works.
 */
class Signals
{
    /** Sends campaigns and emails. */
    public const WORKER = 'worker';

    /** Tells customers' servers about their messages, and helps with urgent ones. */
    public const API_WORKER = 'api-worker';

    /** Starts scheduled campaigns and delivery checks. */
    public const SCHEDULER = 'scheduler';

    public static function beat(string $process): void
    {
        Cache::forever("operations:beat:{$process}", now()->getTimestamp());
    }

    /** When a process last showed it was running. One never seen gets its full time from now. */
    public static function lastBeat(string $process): Carbon
    {
        Cache::add("operations:beat:{$process}", now()->getTimestamp());

        return Carbon::createFromTimestamp(Cache::get("operations:beat:{$process}"), config('app.timezone'));
    }

    /** @param  array<string, array{balance: float|null, at: int}>  $balances  by supplier */
    public static function setBalances(array $balances): void
    {
        Cache::forever('operations:balances', $balances);
    }

    public static function balances(): array
    {
        return Cache::get('operations:balances', []);
    }

    public static function mixerFailed(string $error): void
    {
        Cache::forever('operations:mixer', [
            'failures' => (self::mixer()['failures'] ?? 0) + 1,
            'error' => mb_strimwidth($error, 0, 200, '…'),
            'at' => now()->getTimestamp(),
        ]);
    }

    public static function mixerWorked(): void
    {
        Cache::forget('operations:mixer');
    }

    /** Failures in a row, or null if the last mix worked. */
    public static function mixer(): ?array
    {
        return Cache::get('operations:mixer');
    }
}
