<?php

namespace App\Http\Middleware\Api;

use App\Support\Api\ApiErrors;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Counts by account, so more keys do not mean more requests. */
class LimitRate
{
    public function handle(Request $request, Closure $next, string $kind): Response
    {
        $tightest = null;

        foreach (config("api.limits.{$kind}") as [$limit, $seconds]) {
            $counter = "api:{$kind}:{$seconds}:{$request->user()->id}";
            $used = RateLimiter::hit($counter, $seconds);
            $state = ['limit' => $limit, 'left' => max(0, $limit - $used), 'reset' => max(1, RateLimiter::availableIn($counter)), 'over' => $used > $limit];

            // The one that is broken, or else the one nearest to it.
            if (! $tightest || $state['over'] || (! $tightest['over'] && $state['left'] < $tightest['left'])) {
                $tightest = $state;
            }
        }

        $response = $tightest['over']
            ? ApiErrors::response($request, 'rate_limited', "Too many requests. Try again in {$tightest['reset']} ".($tightest['reset'] === 1 ? 'second.' : 'seconds.'))
            : $next($request);

        $response->headers->add([
            'RateLimit-Limit' => (string) $tightest['limit'],
            'RateLimit-Remaining' => (string) $tightest['left'],
            'RateLimit-Reset' => (string) $tightest['reset'],
            ...($tightest['over'] ? ['Retry-After' => (string) $tightest['reset']] : []),
        ]);

        return $response;
    }
}
