<?php

namespace App\Services\Sms\Providers;

use App\Enums\DeliveryStatus;
use App\Enums\SmsRoute;
use App\Interfaces\SmsProviderInterface;
use App\Interfaces\TracksSmsBatches;
use App\Models\SmsBatch;
use App\Services\Sms\Dto\RecipientReport;
use App\Services\Sms\Dto\SmsDeliveryResult;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * @see https://api.smslive247.com/index.html (API v5)
 */
class SmsLive247Provider implements SmsProviderInterface, TracksSmsBatches
{
    private string $baseUrl = 'https://api.smslive247.com/api/v5';

    public function __construct(
        private string $apiKey
    ) {}

    public function name(): string
    {
        return 'smslive247';
    }

    public function routes(): array
    {
        return [SmsRoute::Promotional];
    }

    public function maxBatchSize(SmsRoute $route): int
    {
        return max(1, (int) config('sms.smslive247_batch_size'));
    }

    public function pushesReports(): bool
    {
        return false;
    }

    public function send(array|string $phoneNumbers, string $message, string $senderId, SmsRoute $route = SmsRoute::Promotional): SmsDeliveryResult
    {
        $msisdns = is_array($phoneNumbers) ? $phoneNumbers : explode(',', $phoneNumbers);

        try {
            $response = $this->client()->post("{$this->baseUrl}/sms/batch", [
                'senderID' => $senderId,
                'messageText' => $message,
                'phoneNumbers' => array_values($msisdns),
            ]);
        } catch (ConnectionException $e) {
            Log::error('❌ No response from SMSLive247', ['error' => $e->getMessage()]);

            return SmsDeliveryResult::connectionFailure($e->getMessage());
        }

        if (! $response->successful()) {
            Log::error('❌ Failed to send SMS (SMSLive247)', ['status' => $response->status(), 'error' => $response->body()]);

            // It answers 500 for this too, but it is a clear no: nothing was sent.
            if (Str::contains((string) $response->json('message'), 'Invalid Sender ID', ignoreCase: true)) {
                return SmsDeliveryResult::failure("Invalid sender ID {$senderId}: not registered with SMSLive247.");
            }

            return SmsDeliveryResult::httpFailure($response->status(), "HTTP {$response->status()}: {$response->body()}");
        }

        $result = SmsDeliveryResult::fromArray($this->data($response->json()), true, provider: $this->name());

        Log::info('✅ SMS batch accepted (SMSLive247)', ['batch_id' => $result->batchId, 'recipients' => count($msisdns)]);

        return $result;
    }

    public function reports(string $providerBatchId): array
    {
        $reports = [];

        foreach ($this->get("/sms/batch/{$providerBatchId}/reports") as $message) {
            // A message can carry several reports; the latest one counts.
            $latest = collect($message['reports'] ?? [])->sortBy('reportDate')->last();
            $status = $latest['status'] ?? null;

            $reports[] = new RecipientReport(
                phoneNumber: (string) ($message['phoneNumber'] ?? $latest['phoneNumber'] ?? ''),
                status: DeliveryStatus::fromProvider($status),
                providerStatus: $status,
                messageId: isset($message['messageID']) ? (string) $message['messageID'] : null,
            );
        }

        return $reports;
    }

    public function batchCharge(string $providerBatchId): ?float
    {
        $charge = SmsDeliveryResult::fromArray($this->get("/sms/batch/{$providerBatchId}"), true)->creditsCharged;

        return $charge > 0 ? $charge : null;
    }

    public function findBatch(SmsBatch $batch): ?string
    {
        $candidates = $this->get('/sms/batch', [
            'PageNumber' => 1,
            'PageSize' => 500,
            'DateFrom' => $batch->submitted_at->copy()->subMinutes(10)->utc()->toIso8601ZuluString(),
        ]);

        $ours = $batch->logs()->pluck('phone_number')
            ->map(fn ($number) => formatPhoneNumber($number, false))
            ->flip();
        $unclear = null;

        foreach ($candidates as $candidate) {
            $id = (string) ($candidate['batchID'] ?? '');

            if ($id === ''
                || ($candidate['messageText'] ?? null) !== $batch->message
                || strcasecmp($candidate['senderID'] ?? '', $batch->sender_id) !== 0
                || SmsBatch::where('provider', $this->name())->where('provider_batch_id', $id)->exists()) {
                continue;
            }

            // Large campaigns submit several batches with the same text, so
            // the recipients decide which one this is.
            $reports = $this->reports($id);

            foreach ($reports as $report) {
                if ($ours->has(formatPhoneNumber($report->phoneNumber, false))) {
                    return $id;
                }
            }

            if ($reports === []) {
                $unclear = $id;
            }
        }

        if ($unclear) {
            throw new Exception("SMSLive247 batch {$unclear} may match but lists no recipients yet.");
        }

        return null;
    }

    public function getBalance(): array
    {
        try {
            $data = $this->get('/accounts/self');

            return [
                'success' => true,
                'balance' => $data['credits'] ?? null,
                'data' => $data,
            ];
        } catch (Exception $e) {
            Log::error('❌ Failed to get balance (SMSLive247)', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function get(string $path, array $query = []): array
    {
        $response = $this->client()->get($this->baseUrl.$path, $query);

        if (! $response->successful()) {
            throw new Exception("HTTP {$response->status()}: {$response->body()}");
        }

        return $this->data($response->json());
    }

    /**
     * The published schema is unwrapped, but responses may nest it in "data".
     */
    private function data(mixed $body): array
    {
        $body = is_array($body) ? $body : [];

        return is_array($body['data'] ?? null) ? $body['data'] : $body;
    }

    private function client(): PendingRequest
    {
        return Http::withToken($this->apiKey)->acceptJson()->asJson()->connectTimeout(10)->timeout(30);
    }
}
