<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\SmsBatchStatus;
use App\Jobs\SendCampaignSms;
use App\Jobs\SubmitSmsBatch;
use App\Jobs\TrackSmsBatch;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\SmsBatch;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\User;
use App\Services\Wallet\SmsBillingService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SendCampaignSmsTest extends TestCase
{
    use RefreshDatabase;

    private const PRICE = 700;

    private const TOP_UP = 1_000_000;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, self::PRICE);
        AppSettings::set(AppSettingsEnum::SHARED_SENDER_ID, 'WindSMS');
    }

    private function numbers(int $count): array
    {
        return array_map(fn ($i) => sprintf('0803%07d', $i), range(1, $count));
    }

    private function campaign(array $attributes = [], int $kobo = self::TOP_UP): Campaign
    {
        $user = User::factory()->create();
        app(WalletService::class)->adjust($user, $kobo, 'Test money');

        return Campaign::factory()->create($attributes + [
            'user_id' => $user->id,
            'message' => 'Hello there',
            'spintax_message' => 'Hello there',
            'recipient_type' => 'manual',
            'phone_numbers' => $this->numbers(3),
            'status' => 'processing',
            'pending_count' => 0,
        ]);
    }

    private function useSmsLive(): void
    {
        config(['sms.fake' => false]);
        AppSettings::set(AppSettingsEnum::SMS_PROVIDER, 'smslive247');
        AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, 'test-key');
    }

    /**
     * Assert what is free and on hold, and that not a kobo has gone missing.
     */
    private function assertWallet(Campaign $campaign, int $free, int $held): void
    {
        $user = $campaign->user->fresh();
        $this->assertSame([$free, $held], [$user->wallet_balance_kobo, $user->wallet_held_kobo]);
        $this->assertSame($free, (int) $user->walletEntries()->sum('amount_kobo'));

        $spent = (int) CampaignLog::where('user_id', $user->id)->where('billing_status', 'charged')->sum('price_kobo');
        $paidIn = (int) $user->walletEntries()->whereIn('type', ['adjustment', 'top_up'])->sum('amount_kobo');
        $this->assertSame($paidIn, $free + $held + $spent);
    }

    public function test_plain_message_goes_out_as_one_batch(): void
    {
        $campaign = $this->campaign();

        SendCampaignSms::dispatchSync($campaign);

        $batch = SmsBatch::sole();
        $this->assertSame('fake', $batch->provider);
        $this->assertSame(3, $batch->recipient_count);
        $this->assertStringStartsWith('FAKE-', $batch->provider_batch_id);
        $this->assertSame(SmsBatchStatus::Submitted, $batch->status);

        $campaign->refresh();
        $this->assertSame('completed', $campaign->status);
        $this->assertSame(3, $campaign->sent_count);
        $this->assertSame(3 * self::PRICE, $campaign->cost_kobo);
        // Held until the delivery reports are in.
        $this->assertWallet($campaign, self::TOP_UP - 2100, 2100);
        // The fake supplier charges 3 Naira a page.
        $this->assertSame(900, $batch->provider_cost_kobo);
    }

    public function test_spintax_uses_one_batch_per_distinct_text(): void
    {
        $campaign = $this->campaign(['spintax_message' => '{Hi|Hello|Hey} there', 'phone_numbers' => $this->numbers(60)]);

        SendCampaignSms::dispatchSync($campaign);

        $this->assertSame(3, SmsBatch::count());
        $this->assertSame(60, (int) SmsBatch::sum('recipient_count'));
        $this->assertSame(3, SmsBatch::distinct()->count('message'));
        $this->assertSame(60, CampaignLog::where('status', 'sent')->count());
    }

    public function test_large_lists_are_split_at_the_provider_limit(): void
    {
        config(['sms.smslive247_batch_size' => 25]);
        $campaign = $this->campaign(['phone_numbers' => $this->numbers(60)]);

        SendCampaignSms::dispatchSync($campaign);

        $this->assertEqualsCanonicalizing([25, 25, 10], SmsBatch::pluck('recipient_count')->all());
    }

    public function test_tagged_campaign_personalises_and_records_the_subscriber(): void
    {
        $campaign = $this->campaign([
            'recipient_type' => 'tags', 'phone_numbers' => null,
            'message' => 'Hi {name}', 'spintax_message' => '{Hi|Hi} {name}, dear {first_name}',
        ]);
        $tag = Tag::factory()->create(['user_id' => $campaign->user_id]);
        $campaign->update(['tag_ids' => [$tag->id]]);
        $subscriber = Subscriber::factory()->create(['user_id' => $campaign->user_id, 'name' => 'Ada | Obi', 'phone_number' => '08031234567']);
        $subscriber->tags()->attach($tag->id);

        SendCampaignSms::dispatchSync($campaign);

        $log = CampaignLog::sole();
        $this->assertSame('Hi Ada | Obi, dear Ada', $log->message_sent);
        $this->assertEquals($campaign->user_id, $log->user_id);
        $this->assertEquals($subscriber->id, $log->subscriber_id);
    }

    public function test_invalid_and_duplicate_numbers_fail_without_charge(): void
    {
        $campaign = $this->campaign(['phone_numbers' => ['08031234567', '2348031234567', '12345']]);

        SendCampaignSms::dispatchSync($campaign);

        $campaign->refresh();
        $this->assertSame(1, $campaign->sent_count);
        $this->assertSame(2, $campaign->failed_count);
        $this->assertSame('completed', $campaign->status);
        // The estimate covered three messages; two were never sent.
        $this->assertWallet($campaign, self::TOP_UP - 700, 700);
    }

    public function test_running_the_jobs_again_sends_nothing_twice(): void
    {
        $this->useSmsLive();
        Http::fake(['*/sms/batch' => Http::response(['batchID' => 7, 'walletCharge' => 9])]);
        $campaign = $this->campaign();

        SendCampaignSms::dispatchSync($campaign);
        SendCampaignSms::dispatchSync($campaign);
        SubmitSmsBatch::dispatchSync(SmsBatch::sole());
        $this->artisan('sms:sync-batches');

        Http::assertSentCount(1);
        $this->assertSame(3, CampaignLog::count());
        $this->assertWallet($campaign, self::TOP_UP - 2100, 2100);
    }

    public function test_rejected_batch_fails_and_is_refunded(): void
    {
        $this->useSmsLive();
        Http::fake(['*/sms/batch' => Http::response(['error' => 'bad sender'], 400)]);
        $campaign = $this->campaign();

        SendCampaignSms::dispatchSync($campaign);

        $log = CampaignLog::first();
        $this->assertSame('failed', $log->status);
        $this->assertEquals($campaign->user_id, $log->user_id);
        $this->assertSame('refunded', $log->billing_status);
        $this->assertSame(3, $campaign->fresh()->failed_count);
        $this->assertWallet($campaign, self::TOP_UP, 0);
    }

    public function test_refused_requests_are_retried_later(): void
    {
        $this->useSmsLive();
        Http::fakeSequence('*/sms/batch')->push('slow down', 429)->push(['batchID' => 7, 'walletCharge' => 9]);
        $campaign = $this->campaign();

        SendCampaignSms::dispatchSync($campaign);
        $this->assertSame(SmsBatchStatus::Queued, SmsBatch::sole()->status);
        $this->assertSame('processing', $campaign->fresh()->status);
        $this->assertWallet($campaign, self::TOP_UP - 2100, 2100);

        $this->travel(10)->minutes();
        $this->artisan('sms:sync-batches');

        $this->assertSame(SmsBatchStatus::Submitted, SmsBatch::sole()->status);
        $this->assertSame('completed', $campaign->fresh()->status);
    }

    public function test_timeout_is_never_resent_and_recovers_when_the_batch_is_found(): void
    {
        $this->useSmsLive();
        $posts = 0;
        Http::fake(function ($request) use (&$posts) {
            if ($request->method() === 'POST') {
                $posts++;

                return Http::failedConnection('cURL error 28: Operation timed out');
            }

            return match (true) {
                str_ends_with($request->url(), '/98/reports') => Http::response([['phoneNumber' => '2349099999999']]),
                str_ends_with($request->url(), '/99/reports') => Http::response([['phoneNumber' => '2348030000002']]),
                str_ends_with($request->url(), '/99') => Http::response(['batchID' => 99, 'walletCharge' => 9]),
                // Batch 98 has the same text but other people's numbers.
                default => Http::response(array_map(fn ($id) => [
                    'batchID' => $id, 'messageText' => 'Hello there', 'senderID' => 'WINDSMS',
                ], [98, 99])),
            };
        });
        $campaign = $this->campaign(['sender_id' => 'WINDSMS']);

        SendCampaignSms::dispatchSync($campaign);
        $this->assertSame(SmsBatchStatus::Uncertain, SmsBatch::sole()->status);
        // The money stays on hold until we know.
        $this->assertWallet($campaign, self::TOP_UP - 2100, 2100);

        $this->travel(2)->minutes();
        TrackSmsBatch::dispatchSync(SmsBatch::sole());

        $this->assertSame('99', SmsBatch::sole()->provider_batch_id);
        $this->assertSame(3, $campaign->fresh()->sent_count);
        $this->assertWallet($campaign, self::TOP_UP - 2100, 2100);
        $this->assertSame(1, $posts);
    }

    public function test_timeout_that_never_reached_the_provider_is_refunded(): void
    {
        $this->useSmsLive();
        $posts = 0;
        Http::fake(function ($request) use (&$posts) {
            return $request->method() === 'POST'
                ? [Http::failedConnection('cURL error 28: Operation timed out'), $posts++][0]
                : Http::response([]);
        });
        $campaign = $this->campaign();

        SendCampaignSms::dispatchSync($campaign);
        for ($i = 0; $i < 5; $i++) {
            $this->travel(15)->minutes();
            TrackSmsBatch::dispatchSync(SmsBatch::sole());
        }

        $this->assertSame(SmsBatchStatus::Failed, SmsBatch::sole()->status);
        $this->assertSame(3, $campaign->fresh()->failed_count);
        $this->assertWallet($campaign, self::TOP_UP, 0);
        $this->assertSame(1, $posts);
    }

    public function test_campaign_that_cannot_be_covered_sends_nothing_until_topped_up(): void
    {
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        config(['sms.smslive247_batch_size' => 1]);
        // Enough for two of the three messages.
        $campaign = $this->campaign([], kobo: 1500);

        SendCampaignSms::dispatchSync($campaign);

        $this->assertSame('paused', $campaign->fresh()->status);
        $this->assertSame(0, SmsBatch::count() + CampaignLog::count());
        $this->assertWallet($campaign, 1500, 0);

        $this->actingAs($campaign->user)->get(route('campaigns.show', $campaign))
            ->assertInertia(fn ($page) => $page->where('unpaid', ['total_kobo' => 2100, 'balance_kobo' => 1500, 'shortfall_kobo' => 600]));
        $this->post(route('campaigns.restart', $campaign))->assertSessionHas('error');
        $this->assertSame('paused', $campaign->fresh()->status);

        app(WalletService::class)->adjust($campaign->user, 600, 'Top up');
        $this->post(route('campaigns.restart', $campaign))->assertSessionHas('success');

        $this->assertSame('completed', $campaign->fresh()->status);
        $this->assertSame(3, $campaign->fresh()->sent_count);
        $this->assertWallet($campaign, 0, 2100);
    }

    public function test_sending_again_at_night_waits_for_the_morning(): void
    {
        $this->travelTo(now('Africa/Lagos')->setTime(23, 0));
        $campaign = $this->campaign(['status' => 'paused']);

        $this->actingAs($campaign->user)->post(route('campaigns.restart', $campaign))->assertSessionHas('success');

        $this->assertSame('scheduled', $campaign->fresh()->status);
        $this->assertSame(0, SmsBatch::count());
        $this->assertWallet($campaign, self::TOP_UP, 0);
    }

    public function test_recipients_added_after_the_hold_are_covered_or_nothing_is_sent(): void
    {
        foreach ([2100 => 'completed', 2000 => 'paused'] as $kobo => $status) {
            $campaign = $this->campaign(['phone_numbers' => $this->numbers(1)], kobo: $kobo);
            app(SmsBillingService::class)->holdCampaign($campaign);
            $campaign->update(['phone_numbers' => $this->numbers(3)]);

            SendCampaignSms::dispatchSync($campaign);

            $this->assertSame($status, $campaign->fresh()->status);
            $status === 'completed'
                ? $this->assertWallet($campaign, 0, 2100)
                : $this->assertWallet($campaign, 2000, 0);
            $this->assertSame($status === 'completed' ? 3 : 0, $campaign->logs()->count());
        }
    }

    public function test_only_the_owner_can_resume(): void
    {
        $campaign = $this->campaign(['status' => 'paused']);

        $this->actingAs(User::factory()->create())->post(route('campaigns.restart', $campaign))->assertForbidden();
    }

    public function test_delivery_progress_is_tracked(): void
    {
        $campaign = $this->campaign(['phone_numbers' => ['08030000001', '08030000002', '08030000099']]);
        SendCampaignSms::dispatchSync($campaign);

        $this->travel(16)->seconds();
        TrackSmsBatch::dispatchSync(SmsBatch::sole());
        $this->assertSame(1, $campaign->fresh()->delivered_count);
        // The third phone is off: not refunded until the network gives up.
        $this->assertSame(DeliveryStatus::Checking, CampaignLog::where('phone_number', '08030000099')->sole()->delivery_status);
        $this->assertSame([0, 0], [$campaign->fresh()->undelivered_count, $campaign->fresh()->refunded_kobo]);
        $this->assertSame(SmsBatchStatus::Submitted, SmsBatch::sole()->status);

        $this->travel(5)->minutes();
        TrackSmsBatch::dispatchSync(SmsBatch::sole());
        $this->assertSame(2, $campaign->fresh()->delivered_count);
        // Two delivered and paid for, one undelivered and refunded.
        $this->assertWallet($campaign, self::TOP_UP - 1400, 0);
        $this->assertSame(1400, $campaign->fresh()->cost_kobo);
        $this->assertSame(700, $campaign->fresh()->refunded_kobo);
        app(SmsBillingService::class)->settle(SmsBatch::sole());
        $this->assertWallet($campaign, self::TOP_UP - 1400, 0);
        $this->assertSame(SmsBatchStatus::Completed, SmsBatch::sole()->status);

        $this->actingAs($campaign->user)->get(route('campaigns.show', $campaign))
            ->assertInertia(fn ($page) => $page->where('summary.delivered', 2)->where('summary.refunded_kobo', 700)->where('live', false));
    }

    public function test_deliveries_without_an_answer_end_as_unconfirmed(): void
    {
        $this->useSmsLive();
        Http::fake([
            '*/reports' => Http::response([]),
            '*/sms/batch' => Http::response(['batchID' => 7, 'walletCharge' => 9]),
        ]);
        SendCampaignSms::dispatchSync($campaign = $this->campaign());

        $this->travel(73)->hours();
        TrackSmsBatch::dispatchSync(SmsBatch::sole());

        $this->assertSame(SmsBatchStatus::Completed, SmsBatch::sole()->status);
        $this->assertSame(DeliveryStatus::Unconfirmed, CampaignLog::first()->delivery_status);
        $this->assertWallet($campaign, self::TOP_UP - 2100, 0);
    }

    public function test_recurring_campaign_schedules_one_next_run_with_the_same_sender_and_route(): void
    {
        $campaign = $this->campaign(['is_recurring' => true, 'recurrence_type' => 'daily', 'sender_id' => 'ACME']);

        SendCampaignSms::dispatchSync($campaign);
        SendCampaignSms::dispatchSync($campaign);

        $next = Campaign::where('id', '!=', $campaign->id)->sole();
        $this->assertSame('scheduled', $next->status);
        $this->assertSame('ACME', $next->sender_id);
        $this->assertNull($next->planned_at);
        $this->assertSame(0, (int) $next->fresh()->sent_count);
    }

    public function test_big_campaigns_are_planned_across_several_jobs(): void
    {
        $campaign = $this->campaign(['phone_numbers' => $this->numbers(2300)], kobo: 2_000_000);
        Queue::fake();

        app()->call([new SendCampaignSms($campaign), 'handle']);
        Queue::assertPushed(SendCampaignSms::class, 1);
        Queue::assertNotPushed(SubmitSmsBatch::class);

        app()->call([new SendCampaignSms($campaign), 'handle']);
        Queue::assertPushed(SubmitSmsBatch::class, SmsBatch::count());

        $this->assertSame(2300, CampaignLog::count());
        $this->assertSame(2300, (int) SmsBatch::sum('recipient_count'));
        $this->assertSame(5, SmsBatch::count());
    }
}
