<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Keys matching this pattern are treated as secrets and encrypted at rest.
     */
    private const SENSITIVE_KEY_PATTERN = '/_(key|secret|token|cookie)$/i';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('settings')
            ->where('type', '!=', 'encrypted')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->get()
            ->each(function ($setting) {
                if (preg_match(self::SENSITIVE_KEY_PATTERN, $setting->key)) {
                    DB::table('settings')
                        ->where('key', $setting->key)
                        ->update([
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
        DB::table('settings')
            ->where('type', 'encrypted')
            ->whereNotNull('value')
            ->get()
            ->each(function ($setting) {
                if (preg_match(self::SENSITIVE_KEY_PATTERN, $setting->key)) {
                    try {
                        $value = Crypt::decryptString($setting->value);
                    } catch (\Throwable $e) {
                        $value = $setting->value;
                    }

                    DB::table('settings')
                        ->where('key', $setting->key)
                        ->update([
                            'value' => $value,
                            'type' => 'string',
                        ]);

                    Cache::forget("setting_{$setting->key}");
                }
            });
    }
};
