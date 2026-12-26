<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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

        // Kept in case a payment has to be replayed by hand, without the
        // reusable card token or who the customer is.
        logger()->channel('paystack')->info(json_encode(Arr::except($request->json()->all(), [
            'data.authorization', 'data.customer', 'data.ip_address', 'data.log',
        ])));

        return $next($request);
    }
}
