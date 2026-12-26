<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Models\CampaignLog;
use App\Models\SmsBatch;
use App\Services\Sms\DeliveryTracker;
use App\Services\Sms\Dto\RecipientReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\IpUtils;

class KudiSmsWebhookController extends Controller
{
    public function __invoke(Request $request, string $secret, DeliveryTracker $tracker)
    {
        $this->authenticate($request, $secret);

        $reference = $request->input('api_reference');
        $number = $request->input('data.recipient');
        $status = $request->input('status');

        if (! is_string($reference) || $reference === '' || ! is_scalar($number) || ! is_string($status)) {
            return response()->json(['message' => 'Ignored']);
        }

        $log = CampaignLog::with('smsBatch.campaign')
            ->where('provider_message_id', $reference)
            ->whereHas('smsBatch', fn ($q) => $q->where('provider', 'kudisms'))
            ->first();

        if (! $log || formatPhoneNumber($log->phone_number, false) !== formatPhoneNumber((string) $number, false)) {
            return response()->json(['message' => 'Ignored']);
        }

        $this->limit($log->smsBatch);

        $description = $request->input('data.description');

        $tracker->record($log->smsBatch, [new RecipientReport(
            phoneNumber: (string) $number,
            // Every callback is final, so a failure is confirmed and an
            // unrecognised status stays unconfirmed.
            status: match ($result = DeliveryStatus::fromProvider($status)) {
                null => DeliveryStatus::Unconfirmed,
                DeliveryStatus::Checking => DeliveryStatus::Undelivered,
                default => $result,
            },
            providerStatus: mb_substr($status.(is_string($description) ? ": {$description}" : ''), 0, 255),
        )]);

        return response()->json(['message' => 'OK']);
    }

    /**
     * KudiSMS does not sign its callbacks or say where they come from, so the
     * secret in the URL identifies them, along with any addresses we have set.
     */
    private function authenticate(Request $request, string $secret): void
    {
        $expected = (string) config('sms.kudisms_webhook_secret');
        $ip = $request->ip();

        if ($expected === '' || ! hash_equals($expected, $secret)) {
            // Only wrong guesses count, so real callbacks are never held up.
            abort_if(! RateLimiter::attempt("kudisms-guess:{$ip}", 30, fn () => true), 429);
            abort(404);
        }

        $allowed = config('sms.kudisms_webhook_ips');
        $known = ! $allowed || IpUtils::checkIp((string) $ip, $allowed);

        // Once a day for each address: this is how to learn which to allow.
        if (Cache::add("kudisms-callback-from:{$ip}", true, now()->addDay())) {
            Log::log($known ? 'info' : 'warning', 'KudiSMS callback '.($known ? 'received' : 'refused: address not allowed'), ['ip' => $ip]);
        }

        abort_unless($known, 404);
    }

    /**
     * Each message gets one final callback, all of which can arrive at once.
     * Three for each message leaves room for repeats and never drops real ones.
     */
    private function limit(SmsBatch $batch): void
    {
        $messages = $batch->campaign?->total_recipients ?? $batch->recipient_count;
        $key = $batch->campaign_id ? "campaign:{$batch->campaign_id}" : "batch:{$batch->id}";

        abort_if(! RateLimiter::attempt("kudisms-callbacks:{$key}", max(60, 3 * $messages), fn () => true, 3600), 429);
    }
}
