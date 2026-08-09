<?php

namespace App\Services\Sms;

use App\Interfaces\SmsProviderInterface;
use App\Services\SettingsService;
use App\Services\Sms\Dto\SmsDeliveryResult;
use App\Services\Sms\Providers\MtnSmsProvider;
use App\Services\Sms\Providers\SmsLive247Provider;

class SmsService
{
    public function __construct(
        private SettingsService $settingsService
    ) {}

    /**
     * Resolve the active SMS provider
     */
    public function resolveProvider(): SmsProviderInterface
    {
        $provider = $this->settingsService->get('sms_provider', 'mtn');

        return match ($provider) {
            'smslive247' => new SmsLive247Provider(
                // todo: we can't save key in the db, it has to be in the .env. if we are usign the env then it has to be encrypted
                // setting model must be able to encrypt and decypt some keys/fields
                $this->settingsService->get('smslive247_api_key', '')
            ),
            'mtn' => new MtnSmsProvider,
            default => new MtnSmsProvider,
        };
    }

    /**
     * Compose and send SMS (Delegates to active provider)
     */
    public function composeSms(
        string|array $msisdns,
        string $message,
        string $senderId
    ): SmsDeliveryResult {
        return $this->resolveProvider()->send($msisdns, $message, $senderId);
    }

    /**
     * Get SMS balance
     */
    public function getBalance(): array
    {
        return $this->resolveProvider()->getBalance();
    }
}
