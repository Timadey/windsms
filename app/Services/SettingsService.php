<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SettingsService
{
    /**
     * Keys matching this pattern are treated as secrets and encrypted at rest.
     */
    protected const SENSITIVE_KEY_PATTERN = '/_(key|secret|token|cookie)$/i';

    /**
     * Get a setting value
     */
    public function get(string $key, $default = null)
    {
        return Cache::rememberForever("setting_{$key}", function () use ($key, $default) {
            $setting = Setting::where('key', $key)->first();

            if (! $setting) {
                return $default;
            }

            $value = $setting->value;

            if ($setting->type === 'encrypted') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    // Value was stored as plaintext before encryption.
                }
            }

            return $value;
        });
    }

    /**
     * Set a setting value
     */
    public function set(string $key, $value, string $type = 'string', string $group = 'general'): Setting
    {
        if ($this->isSensitiveKey($key)) {
            $type = 'encrypted';
            $value = Crypt::encryptString((string) $value);
        }

        $setting = Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'group' => $group,
            ]
        );

        Cache::forget("setting_{$key}");

        return $setting;
    }

    /**
     * Get all settings for a group
     */
    public function all(?string $group = null)
    {
        $query = Setting::query();

        if ($group) {
            $query->where('group', $group);
        }

        return $query->get()->mapWithKeys(function ($setting) {
            $value = $setting->value;

            if ($this->isSensitiveKey($setting->key)) {
                // Never leak secrets to the UI; expose a placeholder instead.
                $value = '';
            } elseif ($setting->type === 'encrypted') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    $value = '';
                }
            }

            return [$setting->key => $value];
        });
    }

    /**
     * Determine if a setting key holds a secret.
     */
    public function isSensitiveKey(string $key): bool
    {
        return (bool) preg_match(self::SENSITIVE_KEY_PATTERN, $key);
    }
}
