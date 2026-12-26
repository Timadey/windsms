<?php

namespace Tests\Feature;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SingleSmsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 500);
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_CORPORATE, 900);
        $this->actingAs($this->user = User::factory()->create());
        $this->app->make(WalletService::class)->adjust($this->user, 100_000, 'Test money');
    }

    private function form(array $changes = []): array
    {
        return $changes + ['route' => 'promotional', 'sender_id' => null, 'recipient_type' => 'manual', 'phone_number' => '0803 456 7890', 'message' => 'Hello'];
    }

    public function test_a_first_message_needs_no_sender_id_and_takes_a_number_as_people_write_it(): void
    {
        $this->post(route('single-sms.store'), $this->form())->assertSessionHasNoErrors()->assertRedirect(route('single-sms.index'));

        $log = CampaignLog::sole();
        $this->assertSame('08034567890', $log->phone_number);
        $this->assertSame(SenderId::SHARED, $log->smsBatch->sender_id);
    }

    public function test_corporate_messages_need_an_approved_sender_id(): void
    {
        $this->post(route('single-sms.store'), $this->form(['route' => 'corporate']))->assertSessionHasErrors('sender_id');
        $this->post(route('single-sms.store'), $this->form(['phone_number' => '12345']))->assertSessionHasErrors('phone_number');
        $this->assertSame(0, CampaignLog::count());
    }

    public function test_the_list_has_only_single_messages_and_only_what_it_shows(): void
    {
        $campaign = Campaign::create(['user_id' => $this->user->id, 'name' => 'Big one', 'message' => 'Hi', 'status' => 'completed', 'recipient_type' => 'manual']);
        foreach ([$this->user->id => null, User::factory()->create()->id => null] as $userId => $none) {
            CampaignLog::create(['user_id' => $userId, 'phone_number' => '08034567890', 'message_sent' => 'Just you', 'status' => 'sent', 'delivery_status' => 'delivered', 'price_kobo' => 699, 'billing_status' => 'charged']);
        }
        CampaignLog::create(['user_id' => $this->user->id, 'campaign_id' => $campaign->id, 'phone_number' => '08034567890', 'message_sent' => 'Everyone', 'status' => 'sent']);

        $this->get(route('single-sms.index'))->assertInertia(fn ($page) => $page->component('SingleSms/Index')
            ->has('messages.data', 1)
            ->has('messages.data.0', fn ($m) => $m->where('text', 'Just you')->where('state', 'delivered')->where('refunded', false)
                ->hasAll(['id', 'name', 'phone', 'reason', 'price_kobo', 'at'])));
    }

    public function test_old_settings_links_still_lead_somewhere(): void
    {
        $this->get('/settings/appearance')->assertRedirect('/settings/profile');
    }
}
