<?php

namespace App\Http\Middleware\Api;

use App\Exceptions\RefusedException;
use App\Models\ApiKey;
use App\Support\Api\ApiErrors;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = $request->bearerToken();

        if (! $secret) {
            throw new RefusedException('missing_api_key', 'Send your API key in a header: Authorization: Bearer wsk_test_...');
        }

        $key = ApiKey::findBySecret($secret);

        if (! $key) {
            return $this->unknown($request);
        }

        $request->attributes->set('api_key', $key);
        $user = $key->user;

        match (true) {
            $key->revoked_at !== null => throw new RefusedException('key_revoked', 'This API key was revoked. Make a new one on the Developers page.'),
            // Only browsers send these. A key that spends money has no business there.
            ! $key->isTest() && ($request->headers->has('Origin') || $request->headers->has('Sec-Fetch-Site')) => throw new RefusedException('live_key_in_browser', 'Live keys only work from a server. Anyone who opens this web page can read the key, so revoke it.'),
            ! $user->hasVerifiedEmail() => throw new RefusedException('email_not_verified', 'Confirm your email address before using the API.'),
            $user->api_disabled_at !== null => throw new RefusedException('api_disabled', 'The API is switched off for this account. Please contact support.'),
            default => null,
        };

        $this->noteUse($key, $request);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    /** Only wrong keys count, so one bad script cannot lock out others on its network. */
    private function unknown(Request $request): Response
    {
        $counter = 'api-bad-key:'.$request->ip();

        if (RateLimiter::tooManyAttempts($counter, config('api.bad_keys_per_minute'))) {
            $response = ApiErrors::response($request, 'rate_limited', 'Too many wrong API keys from this address. Wait a minute.');
            $response->headers->set('Retry-After', (string) RateLimiter::availableIn($counter));

            return $response;
        }

        RateLimiter::hit($counter);

        throw new RefusedException('invalid_api_key', 'This API key does not exist. Check that all of it was copied.');
    }

    /** At most once a minute, so busy keys do not write on every call. */
    private function noteUse(ApiKey $key, Request $request): void
    {
        if ($key->last_ip !== $request->ip() || ! $key->last_used_at?->gt(now()->subMinute())) {
            $key->update(['last_used_at' => now(), 'last_ip' => $request->ip()]);
        }
    }
}
