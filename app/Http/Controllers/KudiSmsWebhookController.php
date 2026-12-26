<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Models\CampaignLog;
use App\Services\Sms\DeliveryTracker;
use App\Services\Sms\Dto\RecipientReport;
use Illuminate\Http\Request;

class KudiSmsWebhookController extends Controller
{
    public function __invoke(Request $request, string $secret, DeliveryTracker $tracker)
    {
        // Callbacks are not signed, so the secret in the URL identifies them.
        $expected = (string) config('sms.kudisms_webhook_secret');
        abort_if($expected === '' || ! hash_equals($expected, $secret), 404);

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
}
