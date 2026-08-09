<?php

namespace Tests\Feature;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\CampaignLog;
use App\Models\User;
use App\Services\SingleSmsService;
use App\Services\Sms\Dto\SmsDeliveryResult;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SingleSmsCreditRecordingTest extends TestCase
{
    use RefreshDatabase;

    private function stubSmsService(float $creditsCharged): void
    {
        $sms = Mockery::mock(SmsService::class);
        $sms->shouldReceive('composeSms')
            ->once()
            ->andReturn(SmsDeliveryResult::fromArray([
                'creditsCharged' => $creditsCharged,
            ], true));

        $this->app->instance(SmsService::class, $sms);

        AppSettings::set(AppSettingsEnum::SMS_PRICE_PER_PART, 5.0);
    }

    public function test_single_sms_records_balance_before_and_after(): void
    {
        $user = User::factory()->create(['credit_balance' => 100.0]);

        $this->stubSmsService(3.4);

        $result = app(SingleSmsService::class)->sendSingleSms([
            'recipient_type' => 'manual',
            'phone_number' => '08012345678',
            'message' => 'Hello there',
            'sender_id' => 'WINDSMS',
        ], $user);

        $this->assertTrue($result['success']);
        $this->assertEquals(96.6, (float) $user->fresh()->credit_balance);

        $log = CampaignLog::query()->first();

        $this->assertNotNull($log);
        $this->assertEquals('sent', $log->status);
        $this->assertEquals(3.4, (float) $log->credits_charged);
        $this->assertEquals(100.0, (float) $log->credit_balance_before);
        $this->assertEquals(96.6, (float) $log->credit_balance_after);
    }

    public function test_single_sms_fallback_charge_when_provider_reports_none(): void
    {
        $user = User::factory()->create(['credit_balance' => 50.0]);

        $this->stubSmsService(0);

        $result = app(SingleSmsService::class)->sendSingleSms([
            'recipient_type' => 'manual',
            'phone_number' => '08012345678',
            'message' => 'Hello there',
            'sender_id' => 'WINDSMS',
        ], $user);

        $this->assertTrue($result['success']);

        // No provider charge => fallback to 1 part * 5.0
        $this->assertEquals(45.0, (float) $user->fresh()->credit_balance);

        $log = CampaignLog::query()->first();

        $this->assertEquals(5.0, (float) $log->credits_charged);
        $this->assertEquals(50.0, (float) $log->credit_balance_before);
        $this->assertEquals(45.0, (float) $log->credit_balance_after);
    }
}
