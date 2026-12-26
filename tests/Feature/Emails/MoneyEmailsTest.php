<?php

namespace Tests\Feature\Emails;

use App\Jobs\SendCampaignSms;
use App\Jobs\TrackSmsBatch;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\SmsBatch;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\CampaignDeliveryReport;
use App\Services\Wallet\SmsBillingService;
use App\Services\Wallet\TopUpService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ReadsEmails;
use Tests\TestCase;

class MoneyEmailsTest extends TestCase
{
    use ReadsEmails, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['sms.fake' => true]);
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 700);
        $this->travelTo('2026-12-26 12:00:00');
        $this->user = User::factory()->create(['name' => 'Bisi Adeyemi']);
    }

    private function campaign(array $numbers, array $more = []): Campaign
    {
        return Campaign::factory()->create($more + [
            'user_id' => $this->user->id, 'name' => "Bisi's <new> menu", 'message' => 'Hello', 'spintax_message' => 'Hello', 'sender_id' => 'BISI',
            'recipient_type' => 'manual', 'phone_numbers' => $numbers, 'total_recipients' => count($numbers), 'is_recurring' => false,
        ]);
    }

    private function pass(int $seconds): void
    {
        $this->travel($seconds)->seconds();
        SmsBatch::where('status', 'submitted')->get()->each(fn ($batch) => TrackSmsBatch::dispatchSync($batch));
        $this->artisan('campaigns:send-emails');
    }

    public function test_one_receipt_for_a_top_up(): void
    {
        $payment = Transaction::create([
            'user_id' => $this->user->id, 'type' => Transaction::TYPE_WALLET_TOP_UP, 'amount_kobo' => 1_000_000, 'fee_kobo' => 25_381,
            'description' => 'Top up', 'status' => 'pending', 'payment_method' => 'paystack', 'reference' => 'WS-TEST',
        ]);
        $paid = ['data' => ['reference' => 'WS-TEST', 'status' => 'success', 'currency' => 'NGN', 'amount' => 1_025_381, 'channel' => 'card', 'authorization' => ['last4' => '4081']]];

        app(TopUpService::class)->confirm(['data' => ['status' => 'failed'] + $paid['data']]);
        $this->assertSame([], $this->subjects());

        app(TopUpService::class)->confirm($paid);
        app(TopUpService::class)->confirm($paid);

        $email = $this->email('₦10,000.00 added to your windsms wallet', $this->user->email);
        $this->assertSays($email, 'Hi Bisi,', 'about 1,428 offer messages', '₦253.81', '₦10,253.81', 'Card ending 4081', '26 Dec 2026, 12:00 PM', 'WS-TEST');
        $this->assertLinksTo($email, route('campaigns.create'));
    }

    public function test_a_campaign_the_wallet_cannot_cover(): void
    {
        app(WalletService::class)->adjust($this->user, 1000, 'Money');
        $campaign = $this->campaign(['08030000001', '08030000002'], ['status' => 'scheduled']);
        SendCampaignSms::dispatchSync($campaign);

        $email = $this->email("Bisi's <new> menu is paused: your wallet is short", $this->user->email);
        $this->assertSays($email, 'nothing has gone out', '₦14.00', '₦10.00');
        $this->assertStringNotContainsString('<new>', $email->getHtmlBody());
        $this->assertLinksTo($email, route('billing.top-up.create', ['amount' => 50_000, 'return' => "campaign:{$campaign->id}"]));
    }

    public function test_a_campaign_whose_sender_id_lost_its_approval(): void
    {
        $campaign = $this->campaign(['08030000001'], ['status' => 'scheduled']);
        $this->user->senderIds()->sole()->reject('Belongs to someone else');
        SendCampaignSms::dispatchSync($campaign);

        $email = $this->email("Bisi's <new> menu is paused: check your sender ID", $this->user->email);
        $this->assertSays($email, 'Hi Bisi,', 'BISI', 'for Offers and news any more', 'charged');
        $this->assertStringNotContainsString('<new>', $email->getHtmlBody());
        $this->assertLinksTo($email, route('sender-ids.index'));
    }

    public function test_a_report_after_six_hours_then_only_the_later_refunds(): void
    {
        app(WalletService::class)->adjust($this->user, 100_000, 'Money');
        // Delivered, refused for DND, and one phone the network keeps trying.
        $campaign = $this->campaign(['08030000001', '08030000088', '08030000003']);
        SendCampaignSms::dispatchSync($campaign);
        $this->pass(300);
        $this->assertSame([], $this->subjects());

        $late = $campaign->logs()->where('phone_number', '08030000003')->sole();
        $late->update(['delivery_status' => 'checking', 'billing_status' => 'held']);
        $late->smsBatch()->update(['status' => 'submitted']);
        $this->user->newQuery()->whereKey($this->user->id)->increment('wallet_held_kobo', 700);
        $this->travel(6)->hours();
        $this->artisan('campaigns:send-emails');
        $this->artisan('campaigns:send-emails');

        $report = $this->email("Bisi's <new> menu: 1 of 3 delivered", $this->user->email);
        $this->assertSays($report, 'as Offers and news', '₦7.00 for failed messages is already back', '1 failed message is still being checked');
        $this->assertLinksTo($report, route('campaigns.report', $campaign));
        $this->assertCount(1, $this->subjects());

        $late->update(['delivery_status' => 'undelivered']);
        app(SmsBillingService::class)->settle($late->smsBatch);
        $this->artisan('campaigns:send-emails');
        $this->artisan('campaigns:send-emails');

        $refund = $this->email('₦7.00 refunded to your windsms wallet', $this->user->email);
        $this->assertSays($refund, "1 message from Bisi's <new> menu couldn't be delivered", formatNaira($this->user->fresh()->wallet_balance_kobo));
        $this->assertCount(2, $this->subjects());
    }

    public function test_repeating_campaigns_only_send_refunds(): void
    {
        app(WalletService::class)->adjust($this->user, 100_000, 'Money');
        SendCampaignSms::dispatchSync($this->campaign(['08030000001', '08030000088'], ['is_recurring' => true, 'recurrence_type' => 'daily']));
        $this->pass(300);
        $this->pass(8 * 3600);

        $this->assertSame(['₦7.00 refunded to your windsms wallet'], $this->subjects());
    }

    public function test_the_bar_always_fills_up(): void
    {
        foreach ([[1138, 24, 38], [1, 1, 1], [9999, 1, 0], [0, 0, 5], [333, 333, 334]] as $counts) {
            $shares = CampaignDeliveryReport::shares($counts);
            $this->assertSame(100, array_sum($shares));
            $this->assertSame(array_map(fn ($c) => $c > 0, $counts), array_map(fn ($s) => $s > 0, $shares));
        }
    }
}
