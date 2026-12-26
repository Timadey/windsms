<?php

namespace App\Services\Ai;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;

/**
 * What the AI mixer uses: the admin settings first, then the environment for
 * anything left blank there.
 */
class AiSettings
{
    public const PROVIDERS = ['cohere', 'openai', 'gemini'];

    /** Chosen in the settings to follow AI_PROVIDER. */
    public const FROM_ENVIRONMENT = 'env';

    public static function provider(): string
    {
        $chosen = AppSettings::get(AppSettingsEnum::AI_PROVIDER);

        return $chosen === self::FROM_ENVIRONMENT ? self::environmentProvider() : $chosen;
    }

    public static function environmentProvider(): string
    {
        return in_array(config('ai.default'), self::PROVIDERS, true) ? config('ai.default') : 'cohere';
    }

    public static function key(string $provider): string
    {
        return self::saved($provider, 'api_key') ?: (string) config("ai.providers.{$provider}.api_key");
    }

    public static function model(string $provider): string
    {
        return self::saved($provider, 'model') ?: (string) config("ai.providers.{$provider}.model");
    }

    /** For the settings page. Says where each key comes from, never what it is. */
    public static function overview(): array
    {
        return [
            'environmentProvider' => self::environmentProvider(),
            'providers' => collect(self::PROVIDERS)->mapWithKeys(fn (string $provider) => [$provider => [
                'key' => match (true) {
                    self::saved($provider, 'api_key') !== '' => 'saved',
                    self::key($provider) !== '' => 'environment',
                    default => 'missing',
                },
                'environmentModel' => (string) config("ai.providers.{$provider}.model"),
            ]])->all(),
        ];
    }

    private static function saved(string $provider, string $what): string
    {
        return AppSettings::get(AppSettingsEnum::from("{$provider}_{$what}"));
    }
}
