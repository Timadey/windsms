<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Illuminate\Support\Facades\Cache;

/**
 * The 6-digit code that confirms a new user's email address. Only a hash is
 * kept, tied to the address it was sent to.
 */
class EmailCodeService
{
    public const MINUTES = 15;

    public const RESEND_SECONDS = 60;

    /** Wrong guesses before a code stops working. */
    private const MAX_ATTEMPTS = 5;

    public function send(User $user): bool
    {
        // One email a minute at most, however often this is asked for.
        if (! Cache::add($this->key($user, 'sent'), now()->addSeconds(self::RESEND_SECONDS)->timestamp, self::RESEND_SECONDS)) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($user, 'attempts'), 0, now()->addMinutes(self::MINUTES));
        Cache::put($this->key($user, 'hash'), $this->hash($user, $code), now()->addMinutes(self::MINUTES));

        try {
            $user->notify(new VerifyEmailCode($code));
        } catch (\Throwable $e) {
            // Their account is fine; let them ask for another code at once.
            report($e);
            $this->forget($user);

            return false;
        }

        return true;
    }

    public function check(User $user, string $code): bool
    {
        $expected = Cache::get($this->key($user, 'hash'));

        // Counted before comparing, so parallel guesses are all counted.
        if (! $expected || Cache::increment($this->key($user, 'attempts')) > self::MAX_ATTEMPTS) {
            return false;
        }

        if (! hash_equals($expected, $this->hash($user, $code))) {
            return false;
        }

        $this->forget($user);

        return true;
    }

    public function secondsUntilResend(User $user): int
    {
        return max(0, (int) Cache::get($this->key($user, 'sent'), 0) - now()->timestamp);
    }

    public function forget(User $user): void
    {
        foreach (['hash', 'attempts', 'sent'] as $part) {
            Cache::forget($this->key($user, $part));
        }
    }

    private function key(User $user, string $part): string
    {
        return "email-code:{$user->id}:{$part}";
    }

    private function hash(User $user, string $code): string
    {
        return hash_hmac('sha256', "{$user->id}|{$user->email}|{$code}", config('app.key'));
    }
}
