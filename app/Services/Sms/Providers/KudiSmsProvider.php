<?php

namespace App\Services\Sms\Providers;

use App\Enums\SmsRoute;
use App\Interfaces\SmsProviderInterface;
use App\Services\Sms\Dto\SmsDeliveryResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * KudiSMS has no endpoint to query a message, so delivery updates only come
 * from its callback (see KudiSmsWebhookController).
 *
 * @see https://documenter.getpostman.com/view/44181644/2sB2cd3HUd
 */
class KudiSmsProvider implements SmsProviderInterface
{
    private const SUCCESS = '000';

    /** Refusals that are about our account rather than the message. */
    private const RETRYABLE = ['100', '101', '109', '114', '185', '187', '401'];

    private string $baseUrl = 'https://my.kudisms.net/api';

    public function __construct(
        private string $apiKey
    ) {}

    public function name(): string
    {
        return 'kudisms';
    }

    public function routes(): array
    {
        return [SmsRoute::Promotional, SmsRoute::Corporate];
    }

    public function maxBatchSize(SmsRoute $route): int
    {
        // The corporate endpoint is documented for a single recipient; the
        // promotional one rejects more than 100 (error 108).
        return $route === SmsRoute::Corporate ? 1 : 100;
    }

    public function pushesReports(): bool
    {
        return true;
    }

    public function send(array|string $phoneNumbers, string $message, string $senderId, SmsRoute $route = SmsRoute::Promotional): SmsDeliveryResult
    {
        $msisdns = is_array($phoneNumbers) ? $phoneNumbers : explode(',', $phoneNumbers);

        $payload = [
            'token' => $this->apiKey,
            'senderID' => $senderId,
            'recipients' => implode(',', $msisdns),
            'message' => $message,
        ];

        if ($route === SmsRoute::Promotional) {
            $payload['gateway'] = '2'; // Refunds the charge for DND numbers.
        }

        try {
            $response = Http::asForm()->acceptJson()->connectTimeout(10)->timeout(30)
                ->post($this->baseUrl.($route === SmsRoute::Corporate ? '/corporate' : '/sms'), $payload);
        } catch (ConnectionException $e) {
            Log::error('❌ No response from KudiSMS', ['error' => $e->getMessage()]);

            return SmsDeliveryResult::connectionFailure($e->getMessage());
        }

        $body = $response->json();
        $code = is_array($body) ? (string) ($body['error_code'] ?? '') : '';

        if ($code === self::SUCCESS) {
            $messageIds = $this->messageIds($body['data'] ?? []);

            Log::info('✅ SMS accepted (KudiSMS)', ['route' => $route->value, 'recipients' => count($msisdns)]);

            return SmsDeliveryResult::fromArray(
                ['cost' => $body['cost'] ?? null, 'balance' => $body['balance'] ?? null, 'messageParts' => $body['page'] ?? null],
                true,
                provider: $this->name(),
                messageIds: $messageIds,
            );
        }

        Log::error('❌ Failed to send SMS (KudiSMS)', ['status' => $response->status(), 'code' => $code, 'message' => $body['msg'] ?? null]);

        if ($code !== '') {
            return SmsDeliveryResult::failure(
                "KudiSMS error {$code}: ".($body['msg'] ?? 'request refused'),
                retryable: in_array($code, self::RETRYABLE, true),
            );
        }

        // A success status without a recognisable body tells us nothing.
        return $response->successful()
            ? SmsDeliveryResult::failure('KudiSMS returned an unrecognised response', uncertain: true)
            : SmsDeliveryResult::httpFailure($response->status(), "HTTP {$response->status()} from KudiSMS");
    }

    public function getBalance(): array
    {
        try {
            $body = Http::asForm()->acceptJson()->connectTimeout(10)->timeout(30)
                ->post("{$this->baseUrl}/balance", ['token' => $this->apiKey])
                ->throw()
                ->json() ?? [];

            return ['success' => true, 'balance' => $body['balance'] ?? null, 'data' => $body];
        } catch (\Exception $e) {
            Log::error('❌ Failed to get balance (KudiSMS)', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Parse "number|id" pairs, given as one string or a list of
     * comma-separated strings.
     *
     * @return array<string, string>
     */
    private function messageIds(array|string $data): array
    {
        $ids = [];

        foreach (explode(',', implode(',', (array) $data)) as $pair) {
            [$number, $id] = array_pad(explode('|', trim($pair), 2), 2, null);

            if ($number && $id) {
                $ids[formatPhoneNumber($number, false)] = $id;
            }
        }

        return $ids;
    }
}
