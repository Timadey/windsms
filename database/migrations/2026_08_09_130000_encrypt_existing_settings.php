<?php

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;

return new class extends Migration
{
    /**
     * Encrypt settings that existed as plaintext before the enum declared
     * encryption. The package fails hard (DecryptException) on any read of a
     * value it cannot decrypt, so existing plaintext rows must be re-written
     * through set() first.
     */
    public function up(): void
    {
        $key = AppSettingsEnum::SMSLIVE247_API_KEY->value;
        $raw = AppSettings::allRaw();

        if (! isset($raw[$key]) || $raw[$key] === null || $raw[$key] === '') {
            return;
        }

        try {
            Crypt::decryptString($raw[$key]); // already ciphertext
        } catch (\Throwable $e) {
            AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, $raw[$key]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $key = AppSettingsEnum::SMSLIVE247_API_KEY->value;
        $raw = AppSettings::allRaw();

        if (! isset($raw[$key]) || $raw[$key] === null) {
            return;
        }

        try {
            $plaintext = Crypt::decryptString($raw[$key]);
            AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, $plaintext);
        } catch (\Throwable $e) {
            // Already plaintext (or unable to decrypt) — leave as-is.
        }
    }
};
