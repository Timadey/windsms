<?php

namespace App\Services\Sms;

use App\Enums\SmsRoute;
use App\Interfaces\SmsProviderInterface;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Services\Sms\Providers\FakeSmsProvider;
use App\Services\Sms\Providers\KudiSmsProvider;
use App\Services\Sms\Providers\MtnSmsProvider;
use App\Services\Sms\Providers\SmsLive247Provider;
use InvalidArgumentException;

class SmsService
{
    /** Providers an admin can choose, by route. */
    public const PROVIDERS = [
        'promotional' => ['smslive247', 'kudisms', 'mtn'],
        'corporate' => ['kudisms'],
    ];

    public function isFake(): bool
    {
        return (bool) config('sms.fake');
    }

    /**
     * Resolve the provider currently serving a route.
     */
    public function resolveProvider(SmsRoute $route = SmsRoute::Promotional): SmsProviderInterface
    {
        if ($this->isFake()) {
            return new FakeSmsProvider;
        }

        $provider = $this->provider(AppSettings::get(match ($route) {
            SmsRoute::Promotional => AppSettingsEnum::SMS_PROVIDER,
            SmsRoute::Corporate => AppSettingsEnum::SMS_PROVIDER_CORPORATE,
        }));

        if (! in_array($route, $provider->routes(), true)) {
            throw new InvalidArgumentException("{$provider->name()} does not support the {$route->value} route.");
        }

        return $provider;
    }

    /**
     * Get a provider by name, for batches already placed with it. While faking,
     * real providers are out of reach here as well.
     */
    public function provider(string $name): SmsProviderInterface
    {
        if ($this->isFake() && $name !== 'fake') {
            throw new InvalidArgumentException("SMS_FAKE is on, so {$name} cannot be used.");
        }

        return match ($name) {
            'smslive247' => new SmsLive247Provider((string) (AppSettings::get(AppSettingsEnum::SMSLIVE247_API_KEY) ?: config('sms.smslive247_api_key'))),
            'kudisms' => new KudiSmsProvider((string) AppSettings::get(AppSettingsEnum::KUDISMS_API_KEY)),
            'mtn' => new MtnSmsProvider,
            'fake' => new FakeSmsProvider,
            default => throw new InvalidArgumentException("Unknown SMS provider: {$name}"),
        };
    }

    /**
     * Get SMS balance
     */
    public function getBalance(SmsRoute $route = SmsRoute::Promotional): array
    {
        return $this->resolveProvider($route)->getBalance();
    }
}
