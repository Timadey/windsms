<?php

namespace App\Services\Sms\Providers;

use App\Interfaces\SmsProviderInterface;
use App\Services\Sms\Dto\SmsDeliveryResult;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsLive247Provider implements SmsProviderInterface
{
    private string $baseUrl = 'https://api.smslive247.com/api/v5';

    public function __construct(
        private string $apiKey
    ) {}

    public function send(array|string $phoneNumbers, string $message, string $senderId): SmsDeliveryResult
    {
        try {
            $msisdns = is_array($phoneNumbers) ? $phoneNumbers : explode(',', $phoneNumbers);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post("{$this->baseUrl}/sms/batch", [
                'senderID' => $senderId,
                'messageText' => $message,
                'phoneNumbers' => array_values($msisdns),
            ]);

            $body = $response->json() ?? [];

            if ($response->successful()) {
                Log::info('✅ SMS sent successfully (SMSLive247)', ['data' => $body]);

                return SmsDeliveryResult::fromArray($response->json('data') ?? $body, true);
            }

            throw new Exception($response->body());
        } catch (Exception $e) {
            Log::error('❌ Failed to send SMS (SMSLive247)', ['error' => $e->getMessage()]);

            return SmsDeliveryResult::failure($e->getMessage());
        }
    }

    public function getBalance(): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.$this->apiKey,
                'Accept' => 'application/json',
            ])->get("{$this->baseUrl}/accounts/self");

            if ($response->successful()) {
                $data = $response->json('data') ?? [];

                return [
                    'success' => true,
                    'balance' => $data['credits'] ?? null,
                    'data' => $data,
                ];
            }

            throw new Exception($response->body());
        } catch (Exception $e) {
            Log::error('❌ Failed to get balance (SMSLive247)', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
