<?php

namespace Tests\Feature;

use App\Jobs\SendCampaignSms;
use App\Jobs\SubmitSmsBatch;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignDraft;
use App\Models\CampaignLog;
use App\Models\SmsBatch;
use App\Models\User;
use App\Services\CampaignProgressService;
use App\Services\Sms\DeliveryTracker;
use App\Services\Sms\SmsService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SharedSenderIdTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Notification::fake();
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 500);
        $this->actingAs($this->user = User::factory()->create());
        app(WalletService::class)->adjust($this->user, 100_000, 'Test money');
    }

    private function share(?string $name)
    {
        $admin = User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]);
        $this->flushSession();
        $response = $this->actingAs($admin)->post(route('admin.settings.update'), ['settings' => [['key' => 'shared_sender_id', 'value' => $name]]]);

        return $response;
    }

    private function asCustomer(): self
    {
        $this->flushSession();

        return $this->actingAs($this->user);
    }

    private function campaign(array $changes = []): Campaign
    {
        return Campaign::create($changes + [
            'user_id' => $this->user->id, 'name' => 'Menu', 'message' => 'Hello', 'spintax_message' => 'Hello', 'route' => 'promotional',
            'recipient_type' => 'manual', 'phone_numbers' => ['08030000001', '08030000002'], 'status' => 'processing', 'total_recipients' => 2,
        ]);
    }

    public function test_an_admin_sets_the_shared_name(): void
    {
        $this->share('Far too long a name')->assertSessionHasErrors('settings.0.value');
        $this->share('Bad!')->assertSessionHasErrors('settings.0.value');
        $this->share('WindSMS')->assertSessionHasNoErrors();
        $this->asCustomer()->get(route('single-sms.create'))->assertInertia(fn ($page) => $page->where('sharedSender', 'WindSMS'));

        $this->share('')->assertSessionHasNoErrors();
        $this->asCustomer()->get(route('single-sms.create'))->assertInertia(fn ($page) => $page->where('sharedSender', null));
    }

    public function test_without_a_shared_name_people_need_their_own(): void
    {
        $this->post(route('single-sms.store'), ['recipient_type' => 'manual', 'phone_number' => '08030000001', 'message' => 'Hi'])->assertSessionHasErrors('sender_id');

        CampaignDraft::of($this->user)->put(['recipient_type' => 'manual', 'phone_numbers' => ['08030000001'], 'message' => 'Hello']);
        $this->put(route('campaigns.create.message.save'), ['message' => 'Hello', 'next' => 'review'])->assertSessionHasErrors('sender_id');
        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page->where('sender', null));
        $this->post(route('campaigns.create.test'), ['phone' => '08030000001'])->assertSessionHasErrors('phone');
        $this->post(route('campaigns.store'))->assertSessionHasErrors('sender_id');

        SendCampaignSms::dispatchSync($campaign = $this->campaign());
        $this->assertSame('paused', $campaign->fresh()->status);
        $this->assertSame([0, 0, 100_000], [CampaignLog::count(), SmsBatch::count(), $this->user->fresh()->wallet_balance_kobo]);
    }

    public function test_a_waiting_campaign_goes_out_under_the_name_set_since(): void
    {
        $this->share('OldName');
        $campaign = $this->campaign(['status' => 'scheduled']);
        $this->share('NewName');

        SendCampaignSms::dispatchSync($campaign);

        $this->assertSame('NewName', $campaign->smsBatches()->sole()->sender_id);
        $this->share('Third');
        $this->asCustomer()->get(route('campaigns.show', $campaign))->assertInertia(fn ($page) => $page->where('campaign.sender_id', 'NewName'));
    }

    public function test_a_name_the_supplier_does_not_know_fails_and_refunds_at_once(): void
    {
        config(['sms.fake' => false]);
        AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, 'test');
        $this->share('WindSMS');
        Http::fake(['api.smslive247.com/*' => Http::response(['code' => 500, 'message' => 'Invalid Sender ID. You can only send messages using a registered Sender ID.'], 500)]);
        Queue::fake([SubmitSmsBatch::class]);

        SendCampaignSms::dispatchSync($campaign = $this->campaign());
        $this->assertGreaterThan(0, $this->user->fresh()->wallet_held_kobo);
        (new SubmitSmsBatch($campaign->smsBatches()->sole()))->handle(...array_map(app(...), [
            SmsService::class, DeliveryTracker::class, CampaignProgressService::class,
        ]));

        $this->assertSame(['completed', 2, 0], [$campaign->fresh()->status, $campaign->fresh()->failed_count, $campaign->fresh()->pending_count]);
        $this->assertSame([100_000, 0], [$this->user->fresh()->wallet_balance_kobo, $this->user->fresh()->wallet_held_kobo]);
        $this->assertSame('Sender ID not accepted', CampaignLog::first()->failureReason());
    }

    public function test_campaigns_with_the_old_fixed_name_follow_the_setting(): void
    {
        $old = $this->campaign(['sender_id' => 'Windnotes']);
        $own = $this->campaign(['sender_id' => 'BISI']);

        (require database_path('migrations/2026_12_27_090000_let_campaigns_follow_the_shared_sender_id.php'))->up();

        $this->assertSame([null, 'BISI'], [$old->fresh()->sender_id, $own->fresh()->sender_id]);
    }
}
