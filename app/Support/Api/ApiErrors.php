<?php

namespace App\Support\Api;

use App\Exceptions\RefusedException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

/** Every error the API can answer with, and the one shape they all have. */
class ApiErrors
{
    /** code => [status, type, what it means and what to do]. The docs list these. */
    public const ALL = [
        'invalid_json' => [400, 'invalid_request_error', 'The body is not valid JSON, or was sent without Content-Type: application/json.'],
        'key_in_url' => [400, 'invalid_request_error', 'An API key was in the web address, where it ends up in logs. Send it in the Authorization header, and revoke that key.'],
        'missing_api_key' => [401, 'authentication_error', 'There is no Authorization: Bearer header.'],
        'invalid_api_key' => [401, 'authentication_error', 'No key like this exists. Check that all of it was copied.'],
        'key_revoked' => [401, 'authentication_error', 'This key was revoked. Make a new one on the Developers page.'],
        'insufficient_balance' => [402, 'balance_error', 'The wallet does not cover the whole send, so nothing was sent. The answer has balance_kobo and required_kobo.'],
        'wallet_frozen' => [402, 'balance_error', 'Sending is paused while a payment dispute is looked at. Contact support.'],
        'api_disabled' => [403, 'permission_error', 'The API is switched off for this account. Contact support.'],
        'email_not_verified' => [403, 'permission_error', 'Confirm the email address of your account first.'],
        'live_key_in_browser' => [403, 'permission_error', 'A live key was used from a web page, where anyone can read it. Call the API from your server, and revoke that key.'],
        'sender_id_not_approved' => [403, 'permission_error', 'The from name is not one of your approved sender IDs.'],
        'sender_id_not_corporate' => [403, 'permission_error', 'The sender ID is approved, but not for the corporate route yet.'],
        'resource_not_found' => [404, 'not_found_error', 'Nothing with this id belongs to this account in this mode. Test keys cannot see live data, or the other way round.'],
        'route_not_found' => [404, 'not_found_error', 'There is no such endpoint. Check the path and the method.'],
        'idempotency_key_in_use' => [409, 'conflict_error', 'The first request with this Idempotency-Key is still running. Try again in a second.'],
        'invalid_phone_number' => [422, 'invalid_request_error', 'One or more numbers are not Nigerian mobile numbers. errors lists each one with its reason.'],
        'message_too_long' => [422, 'invalid_request_error', 'The text is more than 3 pages.'],
        'message_empty' => [422, 'invalid_request_error', 'text is missing or empty.'],
        'too_many_recipients' => [422, 'invalid_request_error', 'One request can hold up to 1,000 numbers. Split longer lists.'],
        'daily_number_limit' => [422, 'invalid_request_error', 'One of the numbers already got the most messages you can send it in a day.'],
        'new_account_limit' => [422, 'invalid_request_error', 'New accounts can send 10,000 live API messages in the 24 hours after making their first live key. After that there is no such limit. Contact support to have it lifted sooner.'],
        'route_not_priced' => [422, 'invalid_request_error', 'This route is not open yet.'],
        'sender_id_protected' => [422, 'invalid_request_error', 'The name looks like a well-known brand. If it is yours, contact support.'],
        'idempotency_key_reused' => [422, 'invalid_request_error', 'This Idempotency-Key was already used with a different request. Use a new key for each new request.'],
        'validation_failed' => [422, 'invalid_request_error', 'A field is missing or has the wrong kind of value. param and errors say which.'],
        'rate_limited' => [429, 'rate_limit_error', 'Too many requests. Wait for the number of seconds in Retry-After.'],
        'internal_error' => [500, 'api_error', 'Something broke on our side. It is safe to try again with the same Idempotency-Key.'],
        'service_unavailable' => [503, 'api_error', 'We are down for a moment, usually for an update. Try again shortly.'],
    ];

    /** Whether a request is for the public API, and not one of our suppliers' callbacks. */
    public static function handles(Request $request): bool
    {
        return $request->is('api/v1', 'api/v1/*') && ! $request->is('api/v1/webhooks/*');
    }

    public static function render(\Throwable $e, Request $request): JsonResponse
    {
        if ($e instanceof RefusedException) {
            return self::response($request, $e->errorCode, $e->getMessage(), $e->param, $e->details);
        }

        if ($e instanceof ValidationException) {
            $errors = collect($e->errors())->map(fn ($messages, $param) => ['param' => $param, 'code' => 'validation_failed', 'message' => $messages[0]])->values()->all();

            return self::response($request, 'validation_failed', $errors[0]['message'], $errors[0]['param'], count($errors) > 1 ? ['errors' => $errors] : []);
        }

        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
        $code = match (true) {
            $status === 404, $e instanceof MethodNotAllowedHttpException => 'route_not_found',
            $status === 429 => 'rate_limited',
            $status === 503 => 'service_unavailable',
            $status === 413 => 'too_many_recipients',
            default => 'internal_error',
        };

        return self::response($request, $code, $code === 'internal_error' ? 'Something went wrong on our side. Please try again.' : self::ALL[$code][2]);
    }

    public static function response(Request $request, string $code, string $message, ?string $param = null, array $details = []): JsonResponse
    {
        [$status, $type] = self::ALL[$code] ?? self::ALL['validation_failed'];
        $request->attributes->set('api_error', $code);

        return response()->json(['error' => array_filter([
            'type' => $type,
            'code' => $code,
            'message' => $message,
            'param' => $param,
        ], fn ($value) => $value !== null) + $details + [
            'doc_url' => url('/docs/errors')."#{$code}",
            'request_id' => self::requestId($request),
        ]], $status, ['X-Request-Id' => self::requestId($request)]);
    }

    public static function requestId(Request $request): string
    {
        if (! $request->attributes->has('api_request_id')) {
            $request->attributes->set('api_request_id', PublicId::make('req'));
        }

        return $request->attributes->get('api_request_id');
    }
}
