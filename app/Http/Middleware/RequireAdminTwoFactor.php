<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminTwoFactor
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_admin && ! $user->two_factor_confirmed_at) {
            return redirect()->route('two-factor.show')->with('error', 'Please enable two-factor authentication on your account before accessing admin features.');
        }

        return $next($request);
    }
}
