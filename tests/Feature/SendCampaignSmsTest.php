<?php

namespace Tests\Feature;

use App\Jobs\SendCampaignSms;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use App\Services\CreditChargeService;
use App\Services\SettingsService;
use App\Services\Sms\Dto\SmsDeliveryResult;
use App\Services\Sms\SmsService;
use App\Services\SpintaxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SendCampaignSmsTest extends TestCase
{
    use RefreshDatabase;

    private function stubSmsService(float $creditsCharged): SmsService
    {
        $sms = Mockery::mock(SmsService::class);
        $sms->shouldReceive('composeSms')
            ->once()
            ->andReturn(SmsDeliveryResult::fromArray([
                'creditsCharged' => $creditsCharged,
            ], true));

        return $sms;
    }

    public function test_tagged_campaign_records_user_id_and_balances(): void
    {
        $user = User::factory()->create(['credit_balance' => 100.0]);
        $tag = Tag::factory()->create(['user_id' => $user->id]);
        $subscriber = Subscriber::factory()->create(['user_id' => $user->id, 'name' => 'Ada']);
        $subscriber->tags()->attach($tag->id);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'message' => 'Hi {name}',
            'spintax_message' => 'Hi {name}',
            'recipient_type' => 'tags',
            'tag_ids' => [$tag->id],
            'status' => 'processing',
            'total_recipients' => 1,
            'pending_count' => 1,
        ]);

        app(SettingsService::class)->set(CreditChargeService::SETTING_PRICE_PER_PART, 5.0);
        app(SettingsService::class)->set(CreditChargeService::SETTING_MARKUP_PERCENT, 0.0);

        $sms = $this->stubSmsService(3.4);

        (new SendCampaignSms($campaign))->handle(
            app(SpintaxService::class),
            $sms,
            app(CreditChargeService::class)
        );

        $log = CampaignLog::query()->firstOrFail();

        $this->assertEquals($user->id, $log->user_id);
        $this->assertEquals($campaign->id, $log->campaign_id);
        $this->assertEquals($subscriber->id, $log->subscriber_id);
        $this->assertEquals(3.4, (float) $log->credits_charged);
        $this->assertEquals(100.0, (float) $log->credit_balance_before);
        $this->assertEquals(96.6, (float) $log->credit_balance_after);

        $this->assertEquals(96.6, (float) $user->fresh()->credit_balance);

        $campaign->refresh();
        $this->assertEquals('completed', $campaign->status);
        $this->assertEquals(1, $campaign->sent_count);
        $this->assertEquals(3.4, (float) $campaign->total_credits);
    }

    public function test_manual_campaign_sets_user_id_on_failed_logs(): void
    {
        $user = User::factory()->create(['credit_balance' => 100.0]);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'message' => 'Hello there',
            'spintax_message' => 'Hello there',
            'recipient_type' => 'manual',
            'phone_numbers' => ['08012345678'],
            'status' => 'processing',
            'total_recipients' => 1,
            'pending_count' => 0,
        ]);

        app(SettingsService::class)->set(CreditChargeService::SETTING_PRICE_PER_PART, 5.0);

        $sms = Mockery::mock(SmsService::class);
        $sms->shouldReceive('composeSms')
            ->once()
            ->andReturn(SmsDeliveryResult::fromArray([
                'error' => 'http 400 invalid phone number',
            ], false, 'http 400 invalid phone number'));

        $this->app->instance(SmsService::class, $sms);

        (new SendCampaignSms($campaign))->handle(
            app(SpintaxService::class),
            $sms,
            app(CreditChargeService::class)
        );

        $log = CampaignLog::query()->firstOrFail();

        $this->assertEquals($user->id, $log->user_id);
        $this->assertEquals('failed', $log->status);
        $this->assertEquals(0, (float) $log->credits_charged);
        $this->assertNull($log->credit_balance_before);
        $this->assertNull($log->credit_balance_after);

        // No debit happens on failure
        $this->assertEquals(100.0, (float) $user->fresh()->credit_balance);
    }
}
