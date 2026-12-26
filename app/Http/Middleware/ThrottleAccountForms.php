<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Limits for forms whose routes belong to Fortify, which sets none of its own. */
class ThrottleAccountForms
{
    /** Tries allowed per address, and in how many seconds. Phone networks share addresses, so these are generous. */
    private const LIMITS = [
        'password.email' => [5, 60],
        'password.update' => [10, 60],
        'register.store' => [20, 600],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route()?->getName();

        if (! isset(self::LIMITS[$route])) {
            return $next($request);
        }

        [$tries, $seconds] = self::LIMITS[$route];
        $key = "{$route}:{$request->ip()}";

        abort_if(RateLimiter::tooManyAttempts($key, $tries), 429, 'Too many tries. Please wait a little and try again.');
        RateLimiter::hit($key, $seconds);

        return $next($request);
    }
}
