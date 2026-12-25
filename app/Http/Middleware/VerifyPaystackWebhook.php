<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaystackWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        // we are going to log all webhooks from paystack in json format, should in case we need to repush by ourselves, due to failure
        logger()->channel('paystack')->info($request->getContent());
        // Ensure POST + signature exists
        if ($request->method() !== 'POST' || ! $request->hasHeader('x-paystack-signature')) {
            return response('Invalid request', 400);
        }

        // Signature validation (HMAC-SHA512)
        $secret = config('services.paystack.secret');
        $signature = $request->header('x-paystack-signature');
        $computed = hash_hmac('sha512', $request->getContent(), $secret);

        if (! hash_equals($signature, $computed)) {
            return response('Invalid signature', 403);
        }

        return $next($request);
    }
}
