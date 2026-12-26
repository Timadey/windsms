<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\SmsRoute;
use App\Jobs\SendCampaignSms;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignDraft;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\User;
use App\Services\Sms\Providers\FakeSmsProvider;
use App\Services\Sms\Providers\KudiSmsProvider;
use App\Services\Sms\Providers\SmsLive247Provider;
use App\Services\Sms\SmsService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 700);
        AppSettings::set(AppSettingsEnum::SHARED_SENDER_ID, 'WindSMS');
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_CORPORATE, 1000);
    }

    private function funded(int $kobo = 10_000): User
    {
        $user = User::factory()->create();
        app(WalletService::class)->adjust($user, $kobo, 'Test money');

        return $user->fresh();
    }

    private function useRealProviders(): void
    {
        config(['sms.fake' => false]);
        AppSettings::set(AppSettingsEnum::KUDISMS_API_KEY, 'kudi-key');
    }

    private function fakeKudi(): void
    {
        Http::fake(['my.kudisms.net/api/corporate' => Http::response([
            'status' => 'success', 'error_code' => '000', 'cost' => '3.50',
            'data' => '2348031234567|msg-1', 'page' => 1, 'balance' => '102,954.20',
        ])]);
    }

    private function sender(User $user, bool $corporate): SenderId
    {
        return SenderId::factory()->create([
            'user_id' => $user->id, 'sender_id' => $corporate ? 'ACMEBANK' : 'ACME', 'status' => 'approved',
            'corporate_approved_at' => $corporate ? now() : null,
        ]);
    }

    public function test_fake_provider_serves_every_route_outside_production(): void
    {
        AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, 'real-key');

        foreach (SmsRoute::cases() as $route) {
            $this->assertInstanceOf(FakeSmsProvider::class, app(SmsService::class)->resolveProvider($route));
        }

        $this->expectException(\InvalidArgumentException::class);
        app(SmsService::class)->provider('smslive247');
    }

    public function test_launch_suppliers_are_the_defaults(): void
    {
        config(['sms.fake' => false]);

        $this->assertInstanceOf(SmsLive247Provider::class, app(SmsService::class)->resolveProvider(SmsRoute::Promotional));
        $this->assertInstanceOf(KudiSmsProvider::class, app(SmsService::class)->resolveProvider(SmsRoute::Corporate));
    }

    public function test_promotional_route_can_switch_supplier(): void
    {
        config(['sms.fake' => false]);
        AppSettings::set(AppSettingsEnum::SMS_PROVIDER, 'kudisms');

        $this->assertInstanceOf(KudiSmsProvider::class, app(SmsService::class)->resolveProvider(SmsRoute::Promotional));
    }

    public function test_every_selectable_provider_supports_its_route(): void
    {
        config(['sms.fake' => false]);

        foreach (SmsService::PROVIDERS as $route => $names) {
            foreach ($names as $name) {
                $this->assertContains(SmsRoute::from($route), app(SmsService::class)->provider($name)->routes());
            }
        }
    }

    public function test_corporate_single_sms_uses_kudisms_and_its_callback(): void
    {
        $this->useRealProviders();
        $this->fakeKudi();
        config(['sms.kudisms_webhook_secret' => 's3cret']);
        $user = $this->funded();
        $this->sender($user, corporate: true);

        $this->actingAs($user)->post(route('single-sms.store'), [
            'route' => 'corporate', 'sender_id' => 'ACMEBANK', 'recipient_type' => 'manual',
            'phone_number' => '08031234567', 'message' => 'Your OTP is 1234',
        ])->assertSessionHas('success');

        Http::assertSent(fn ($r) => $r['recipients'] === '2348031234567' && $r['token'] === 'kudi-key'
            && $r['senderID'] === 'ACMEBANK' && ! isset($r['gateway']));
        $log = CampaignLog::sole();
        $this->assertSame('msg-1', $log->provider_message_id);
        $this->assertNull($log->delivery_status);
        $this->assertSame([9000, 1000], [$user->fresh()->wallet_balance_kobo, $user->fresh()->wallet_held_kobo]);
        $this->assertSame(350, SmsBatch::sole()->provider_cost_kobo);

        $payload = ['status' => 'UNDELIVRD', 'api_reference' => 'msg-1', 'data' => [
            'code' => '99', 'recipient' => '2348031234567', 'description' => 'Recipient is on DND',
        ]];
        $this->postJson('/api/v1/webhooks/sms/kudisms/wrong', $payload)->assertNotFound();
        $this->postJson('/api/v1/webhooks/sms/kudisms/s3cret', ['data' => ['recipient' => '2349000000000']] + $payload)->assertOk();
        $this->assertNull($log->fresh()->delivery_status);

        $this->postJson('/api/v1/webhooks/sms/kudisms/s3cret', $payload)->assertOk();
        $this->assertSame(DeliveryStatus::Undelivered, $log->fresh()->delivery_status);

        $this->assertSame([10_000, 0], [$user->fresh()->wallet_balance_kobo, $user->fresh()->wallet_held_kobo]);

        // A later, conflicting callback does not rewrite a final status.
        $this->postJson('/api/v1/webhooks/sms/kudisms/s3cret', ['status' => 'DELIVRD'] + $payload)->assertOk();
        $this->assertSame(DeliveryStatus::Undelivered, $log->fresh()->delivery_status);
    }

    public function test_webhook_is_closed_until_a_secret_is_set(): void
    {
        config(['sms.kudisms_webhook_secret' => null]);

        $this->postJson('/api/v1/webhooks/sms/kudisms/anything', [])->assertNotFound();
    }

    public function test_corporate_campaign_sends_one_request_per_recipient(): void
    {
        $this->useRealProviders();
        $this->fakeKudi();
        $campaign = Campaign::factory()->create([
            'user_id' => $this->funded()->id, 'route' => 'corporate',
            'spintax_message' => 'Service notice', 'recipient_type' => 'manual',
            'phone_numbers' => ['08031234567', '08031234568'], 'sender_id' => 'ACMEBANK',
        ]);

        SendCampaignSms::dispatchSync($campaign);

        Http::assertSentCount(2);
        $this->assertSame(2, SmsBatch::where('route', 'corporate')->where('provider', 'kudisms')->count());
        $this->assertSame('completed', $campaign->fresh()->status);
    }

    public function test_corporate_route_needs_a_corporate_sender_id(): void
    {
        $user = $this->funded();
        $this->sender($user, corporate: false);
        $campaign = [
            'name' => 'Notice', 'message' => 'Hello', 'recipient_type' => 'manual',
            'phone_numbers' => ['08031234567'], 'dispatch_now' => true,
        ];

        $this->actingAs($user);
        $this->sendDraft($user, $campaign + ['route' => 'corporate', 'sender_id' => 'ACME'])->assertSessionHasErrors('sender_id');
        $this->sendDraft($user, $campaign + ['route' => 'corporate'])->assertSessionHasErrors('sender_id');
        $this->sendDraft($user, $campaign + ['route' => 'nonsense'])->assertSessionHasErrors('route');
        $this->sendDraft($user, $campaign + ['sender_id' => 'ACME'])->assertSessionHasNoErrors();

        $this->assertSame(SmsRoute::Promotional, Campaign::sole()->route);
    }

    private function sendDraft(User $user, array $data)
    {
        CampaignDraft::updateOrCreate(['user_id' => $user->id], ['data' => $data]);

        return $this->post(route('campaigns.store'));
    }

    public function test_unapproved_sender_id_is_refused(): void
    {
        $user = $this->funded();
        SenderId::factory()->create(['user_id' => $user->id, 'sender_id' => 'PENDING', 'status' => 'pending']);

        $this->actingAs($user)->post(route('single-sms.store'), [
            'sender_id' => 'PENDING', 'recipient_type' => 'manual', 'phone_number' => '08031234567', 'message' => 'Hi',
        ])->assertSessionHasErrors('sender_id');
    }

    public function test_admin_pages_and_corporate_approval(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]);
        $sender = $this->sender(User::factory()->create(), corporate: false);

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertInertia(fn ($page) => $page->where('fakeSms', true)->where('settings.kudisms_api_key', ''));

        $this->post(route('admin.sender-ids.corporate', $sender))->assertSessionHas('success');
        $this->assertNotNull($sender->fresh()->corporate_approved_at);

        $this->post(route('admin.pricing.update'), ['promotional_cost_kobo' => 699, 'corporate_cost_kobo' => 0, 'markup_basis_points' => 0])->assertSessionHasErrors('corporate_cost_kobo');
        $this->post(route('admin.pricing.update'), ['promotional_cost_kobo' => 699, 'corporate_cost_kobo' => 1200, 'markup_basis_points' => 2500])->assertSessionHasNoErrors();
        $this->assertSame(1200, AppSettings::get(AppSettingsEnum::SUPPLIER_COST_CORPORATE));

        $this->actingAs(User::factory()->create())->post(route('admin.sender-ids.corporate', $sender))->assertUnauthorized();
    }
}
