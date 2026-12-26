<?php

namespace App\Http\Middleware\Api;

use App\Exceptions\RefusedException;
use App\Models\ApiRequest;
use App\Support\Api\ApiErrors;
use App\Support\Api\Masker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** The outside of every API call: its id, what we accept, and the request log. */
class HandleApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('api_started', hrtime(true));
        $request->headers->set('Accept', 'application/json');

        if (str_contains(rawurldecode((string) $request->server('QUERY_STRING')), 'wsk_')) {
            throw new RefusedException('key_in_url', 'Send your API key in the Authorization header, not in the web address. Revoke this key, as it may now be in logs.');
        }

        if ($request->getContent() !== '' && (! $request->isJson() || ! is_array(json_decode($request->getContent(), true)))) {
            throw new RefusedException('invalid_json', 'The body must be a JSON object, sent with Content-Type: application/json.');
        }

        $response = $next($request);
        $response->headers->set('X-Request-Id', ApiErrors::requestId($request));
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /** After the answer has gone, so logging never slows a call down. */
    public function terminate(Request $request, Response $response): void
    {
        $key = $request->attributes->get('api_key');

        if (! $key) {
            return; // Not from anyone we know.
        }

        // These come before or instead of the rate limit, so a script stuck in
        // a loop could otherwise fill the log. One a second shows the problem.
        if (in_array($response->getStatusCode(), [401, 403, 429], true) && ! Cache::add("api-refusal-logged:{$key->id}", true, 1)) {
            return;
        }

        rescue(fn () => ApiRequest::create([
            'request_id' => ApiErrors::requestId($request),
            'user_id' => $key->user_id,
            'api_key_id' => $key->id,
            'mode' => $key->mode,
            'method' => $request->method(),
            'path' => mb_substr(Masker::text('/'.ltrim(preg_replace('#^api#', '', $request->path()), '/').($request->getQueryString() ? '?'.urldecode($request->getQueryString()) : '')), 0, 255),
            'status' => $response->getStatusCode(),
            'error_code' => $request->attributes->get('api_error'),
            'ip' => $request->ip(),
            'ms' => intdiv(hrtime(true) - $request->attributes->get('api_started', hrtime(true)), 1_000_000),
            'request_body' => Masker::json($request->getContent()),
            'response_body' => Masker::json((string) $response->getContent()),
        ]));
    }
}
