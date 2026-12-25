<?php

namespace App\Services\Sms;

use App\Interfaces\SmsProviderInterface;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Services\Sms\Dto\SmsDeliveryResult;
use App\Services\Sms\Providers\MtnSmsProvider;
use App\Services\Sms\Providers\SmsLive247Provider;

class SmsService
{
    /**
     * Resolve the active SMS provider
     */
    public function resolveProvider(): SmsProviderInterface
    {
        $provider = AppSettings::get(AppSettingsEnum::SMS_PROVIDER);

        return match ($provider) {
            'smslive247' => new SmsLive247Provider(
                AppSettings::get(AppSettingsEnum::SMSLIVE247_API_KEY)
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
