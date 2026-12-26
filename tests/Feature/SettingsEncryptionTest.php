<?php

namespace Tests\Feature;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class SettingsEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_values_are_encrypted_at_rest(): void
    {
        AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, 'sk-live-secret');

        $row = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'smslive247_api_key')
            ->first();

        $this->assertNotNull($row);
        $this->assertNotSame('sk-live-secret', $row->value);
        $this->assertSame('sk-live-secret', Crypt::decryptString($row->value));
    }

    public function test_get_returns_plaintext_for_encrypted_values(): void
    {
        AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, 'sk-live-secret');

        $this->assertSame('sk-live-secret', AppSettings::get(AppSettingsEnum::SMSLIVE247_API_KEY));
    }

    public function test_unset_keys_return_declared_defaults(): void
    {
        $this->assertSame('smslive247', AppSettings::get(AppSettingsEnum::SMS_PROVIDER));
        $this->assertSame(0, AppSettings::get(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL));
        $this->assertSame(0, AppSettings::get(AppSettingsEnum::SUPPLIER_COST_CORPORATE));

        $this->assertDatabaseMissing('settings', ['key' => 'sms_provider']);
    }

    public function test_non_sensitive_values_are_not_encrypted(): void
    {
        AppSettings::set(AppSettingsEnum::SMS_PROVIDER, 'mtn');

        $row = \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', 'sms_provider')
            ->first();

        $this->assertSame('mtn', $row->value);
    }

    public function test_strict_writes_throw_on_invalid_values(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 'not-a-number');
    }
}
