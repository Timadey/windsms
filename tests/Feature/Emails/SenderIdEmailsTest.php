<?php

namespace Tests\Feature\Emails;

use App\Enums\SmsRoute;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\User;
use App\Services\SenderIdService;
use App\Services\Wallet\SupplierCostMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ReadsEmails;
use Tests\TestCase;

class SenderIdEmailsTest extends TestCase
{
    use ReadsEmails, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.admin_address' => 'team@example.com', 'sms.fake' => true]);
        $this->travelTo('2026-12-26 09:20:00');
        $this->actingAs($this->user = User::factory()->create(['name' => 'Bisi Adeyemi']));
    }

    private function request(string $name): SenderId
    {
        $this->post(route('sender-ids.store'), ['sender_id' => $name, 'purpose' => "Offers for Bisi's customers"])->assertSessionMissing('error');

        return SenderId::where('sender_id', $name)->sole();
    }

    public function test_a_request_tells_the_customer_and_the_team(): void
    {
        $this->request('BisiBakes');

        $email = $this->email("We've got your sender ID request: BisiBakes", $this->user->email);
        $this->assertSays($email, 'Hi Bisi,', '24 to 72 hours');
        $this->assertLinksTo($email, route('subscribers.index'));

        $email = $this->email('Sender ID to review: BisiBakes', 'team@example.com');
        $this->assertSays($email, 'Bisi Adeyemi', $this->user->email, "Offers for Bisi's customers", '26 Dec 2026, 9:20 AM', '1 request');
        $this->assertLinksTo($email, route('admin.sender-ids.index', ['status' => 'pending']));
    }

    public function test_requests_still_work_without_a_team_address(): void
    {
        config(['mail.admin_address' => null]);
        $this->request('BisiBakes');

        $this->assertCount(1, $this->subjects());
    }

    public function test_the_decision_is_sent_once(): void
    {
        $service = app(SenderIdService::class);
        $good = $this->request('BisiBakes');
        $service->approveSenderId($good);
        $service->approveSenderId($good->fresh());

        $this->assertLinksTo($this->email('BisiBakes is approved. You can send now', $this->user->email), route('campaigns.create'));

        $service->rejectSenderId($this->request('FREEGIFT'), "It doesn't match your business name.");
        $email = $this->email("FREEGIFT wasn't approved", $this->user->email);
        $this->assertSays($email, "It doesn't match your business name.");
        $this->assertLinksTo($email, route('sender-ids.create'));
    }

    public function test_a_supplier_cost_change_is_sent_once_per_change(): void
    {
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 655);
        AppSettings::set(AppSettingsEnum::MARKUP_BASIS_POINTS, 2850);
        $batch = SmsBatch::create([
            'user_id' => $this->user->id, 'route' => 'promotional', 'provider' => 'fake', 'sender_id' => 'BISI', 'message' => 'Hi', 'message_parts' => 1,
            'recipient_count' => 10, 'status' => 'completed', 'provider_cost_kobo' => 6900, 'submitted_at' => now(),
        ]);
        $monitor = app(SupplierCostMonitor::class);
        $monitor->check(SmsRoute::Promotional);
        $monitor->check(SmsRoute::Promotional);

        $email = $this->email('Supplier cost changed on Promo: ₦6.55 to ₦6.90', 'team@example.com');
        $this->assertSays($email, '28.5%', '₦8.42', '₦8.87');
        $this->assertLinksTo($email, route('admin.pricing.index'));

        $batch->update(['provider_cost_kobo' => 7000]);
        $monitor->check(SmsRoute::Promotional);
        $this->email('Supplier cost changed on Promo: ₦6.55 to ₦7.00', 'team@example.com');
        $this->assertCount(2, $this->subjects());
    }
}
