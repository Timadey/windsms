<?php

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $service = app(SettingsService::class);

        Setting::query()->get(['key', 'value', 'type'])->each(function (Setting $setting) use ($service) {
            if ($setting->type !== 'encrypted' && $service->isSensitiveKey($setting->key) && $setting->value !== null && $setting->value !== '') {
                $setting->update([
                    'value' => Crypt::encryptString((string) $setting->value),
                    'type' => 'encrypted',
                ]);

                Cache::forget("setting_{$setting->key}");
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $service = app(SettingsService::class);

        Setting::where('type', 'encrypted')->get(['key', 'value'])->each(function (Setting $setting) use ($service) {
            if ($service->isSensitiveKey($setting->key)) {
                try {
                    $value = Crypt::decryptString($setting->value);
                } catch (\Throwable $e) {
                    $value = $setting->value;
                }

                $setting->update([
                    'value' => $value,
                    'type' => 'string',
                ]);

                Cache::forget("setting_{$setting->key}");
            }
        });
    }
};
