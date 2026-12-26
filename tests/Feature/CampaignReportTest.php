<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Jobs\SendCampaignSms;
use App\Jobs\TrackSmsBatch;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private SenderId $sender;

    protected function setUp(): void
    {
        parent::setUp();

        config(['sms.fake' => true]);
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 700);
        AppSettings::set(AppSettingsEnum::SHARED_SENDER_ID, 'WindSMS');
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_CORPORATE, 1000);
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        $this->user = User::factory()->create();
        $this->sender = SenderId::factory()->create(['user_id' => $this->user->id, 'sender_id' => 'BISI', 'status' => 'approved', 'corporate_approved_at' => now()]);
        app(WalletService::class)->adjust($this->user, 100_000, 'Money');
        $this->actingAs($this->user->fresh());
    }

    /** Two delivered, two on Do Not Disturb, one with the phone off, one invalid. */
    private function sent(): Campaign
    {
        $campaign = Campaign::factory()->create([
            'user_id' => $this->user->id, 'name' => 'Menu', 'message' => 'Hello', 'spintax_message' => 'Hello', 'sender_id' => 'BISI', 'recipient_type' => 'manual',
            'phone_numbers' => ['08030000001', '08030000002', '08030000088', '08030000188', '08030000099', '12345'], 'total_recipients' => 6, 'is_recurring' => false,
        ]);
        SendCampaignSms::dispatchSync($campaign);

        return $campaign->fresh();
    }

    private function track(int $seconds): void
    {
        $this->travel($seconds)->seconds();
        SmsBatch::where('status', 'submitted')->get()->each(fn ($batch) => TrackSmsBatch::dispatchSync($batch));
    }

    public function test_failures_are_checking_until_confirmed_then_refunded(): void
    {
        $campaign = $this->sent();
        $this->track(16);

        // Every second number answers first: 001, 088, and 099 with its phone off.
        $this->get(route('campaigns.show', $campaign))->assertInertia(fn ($page) => $page
            ->where('campaign.stage', 'sending')->where('live', true)
            ->where('summary.delivered', 1)->where('summary.awaiting', 2)->where('summary.failed', 3)
            ->where('summary.checking', 1)->where('summary.refunded_kobo', 700));
        $this->get(route('campaigns.report', [$campaign, 'tab' => 'failed']))->assertInertia(fn ($page) => $page
            ->where('numbers.data.0.reason', 'Do Not Disturb')->where('numbers.data.0.money', 'refunded')->where('numbers.data.0.phone', '0803 *** 0088')
            ->where('numbers.data.1.reason', 'Phone off')->where('numbers.data.1.money', 'checking')
            ->where('numbers.data.2.reason', 'Not a valid number')->where('numbers.data.2.money', 'free'));

        $this->track(300);
        $this->get(route('campaigns.show', $campaign))->assertInertia(fn ($page) => $page
            ->where('campaign.stage', 'done')->where('live', false)
            ->where('summary.delivered', 2)->where('summary.awaiting', 0)->where('summary.failed', 4)
            ->where('summary.checking', 0)->where('summary.refunded_kobo', 2100)->where('summary.cost_kobo', 1400));
    }

    public function test_do_not_disturb_numbers_are_resent_once_on_corporate(): void
    {
        $campaign = $this->sent();
        $this->track(16);
        $this->track(300);
        $this->get(route('campaigns.report', [$campaign, 'tab' => 'failed']))->assertInertia(fn ($page) => $page
            ->where('resend', ['on_dnd' => 2, 'count' => 2, 'total_kobo' => 2000, 'needs_sender' => false, 'done' => false]));

        $this->post(route('campaigns.resend', $campaign), ['quoted_kobo' => 1999])->assertSessionHas('error');
        $this->post(route('campaigns.resend', $campaign), ['quoted_kobo' => 2000])->assertSessionMissing('error');
        $this->post(route('campaigns.resend', $campaign), ['quoted_kobo' => 2000])->assertSessionHas('error');

        $resend = Campaign::where('resend_of_id', $campaign->id)->sole();
        $this->assertSame(['08030000088', '08030000188'], $resend->logs()->orderBy('phone_number')->pluck('phone_number')->all());
        $this->assertSame(['Hello'], $resend->logs()->distinct()->pluck('message_sent')->all());
        $this->assertSame(2000, $this->user->fresh()->wallet_held_kobo);

        $this->track(16);
        $this->track(300);
        $this->assertSame(2, $resend->logs()->where('delivery_status', DeliveryStatus::Delivered->value)->count());
    }

    public function test_resending_needs_a_corporate_sender_and_the_owner(): void
    {
        $campaign = $this->sent();
        $this->track(300);
        $this->sender->update(['corporate_approved_at' => null]);

        $this->post(route('campaigns.resend', $campaign))->assertSessionHas('error');
        $this->assertSame(1, Campaign::count());

        $this->actingAs(User::factory()->create());
        $this->post(route('campaigns.resend', $campaign))->assertForbidden();
        $this->get(route('campaigns.report', $campaign))->assertForbidden();
    }

    public function test_the_list_can_be_filtered_and_searched(): void
    {
        $this->sent();
        Campaign::factory()->create(['user_id' => $this->user->id, 'name' => 'Later 100%', 'status' => 'scheduled', 'is_recurring' => false]);
        $names = fn (array $query) => collect($this->get(route('campaigns.index', $query))->viewData('page')['props']['campaigns']['data'])->pluck('name')->all();

        $this->assertSame(['Later 100%', 'Menu'], $names([]));
        $this->assertSame(['Menu'], $names(['show' => 'sending']));
        $this->assertSame(['Later 100%'], $names(['show' => 'scheduled']));
        $this->assertSame([], $names(['show' => 'done']));
        $this->assertSame(['Later 100%'], $names(['search' => '0%']));

        $this->track(16);
        $this->track(300);
        $this->assertSame(['Menu'], $names(['show' => 'done']));
    }

    public function test_supplier_wording_is_understood(): void
    {
        $words = [
            'DELIVRD' => 'delivered', 'UNDELIV' => 'undelivered', 'REJECTED DND' => 'undelivered', 'Failed' => 'undelivered',
            'Absent subscriber' => 'checking', 'Temporary failure, will retry' => 'checking', 'Failed: phone switched off' => 'checking',
            'UNDELIVERED: ABSENT SUBSCRIBER' => 'undelivered', 'SENT' => null,
        ];

        foreach ($words as $text => $expected) {
            $this->assertSame($expected, DeliveryStatus::fromProvider($text)?->value, $text);
        }

        $this->assertSame('Number not in use', (new CampaignLog(['delivery_status' => 'undelivered', 'provider_status' => 'Unknown subscriber']))->failureReason());
    }
}
