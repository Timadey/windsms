<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleForgotPassword
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('password.email')) {
            return $next($request);
        }

        $key = 'forgot-password:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response('Too many password reset requests.', 429);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
