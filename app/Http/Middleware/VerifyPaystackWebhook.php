<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaystackWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.paystack.secret');

        // Without a key anyone could work out a valid signature.
        if ($secret === '') {
            logger()->error('Paystack webhook refused: PAYSTACK_SECRET_KEY is not set.');

            return response('Not available', 503);
        }

        $signature = $request->header('x-paystack-signature');

        if (! is_string($signature)) {
            return response('Invalid request', 400);
        }

        if (! hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            return response('Invalid signature', 403);
        }

        // The whole message as Paystack sent it, in case we have to replay it
        // ourselves. Only genuine ones, so strangers cannot fill the log.
        logger()->channel('paystack')->info($request->getContent());

        return $next($request);
    }
}
