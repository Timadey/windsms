<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Links in emails, such as password resets, must not follow whatever address
 * the request claims to be for.
 *
 * Only for requests, never in a service provider: Wayfinder would write the
 * address into the front end's links while the site is being built.
 */
class UseOwnAddress
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()) {
            URL::forceRootUrl(config('app.url'));
        }

        return $next($request);
    }
}
