<?php

namespace Tests\Feature;

use App\Enums\SmsBatchStatus;
use App\Exceptions\WalletFrozenException;
use App\Jobs\SendCampaignSms;
use App\Jobs\SubmitSmsBatch;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignDraft;
use App\Models\CampaignLog;
use App\Models\PaymentDispute;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Wallet\DisputeService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\ReadsEmails;
use Tests\TestCase;

class PaymentDisputeTest extends TestCase
{
    use ReadsEmails, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['services.paystack.secret' => 'sk', 'mail.admin_address' => 'team@example.com', 'sms.fake' => true]);
        $this->travelTo('2026-12-26 12:00:00');
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 500);
        AppSettings::set(AppSettingsEnum::SHARED_SENDER_ID, 'WindSMS');
        $this->user = User::factory()->create(['name' => 'Bisi <Adeyemi>', 'email' => 'bisi@example.com']);
        app(WalletService::class)->adjust($this->user, 100_000, 'Money');
        Transaction::create([
            'user_id' => $this->user->id, 'type' => Transaction::TYPE_WALLET_TOP_UP, 'amount_kobo' => 1_000_000, 'fee_kobo' => 25_381,
            'description' => 'Top up', 'status' => 'completed', 'payment_method' => 'paystack', 'paid_with' => 'Card ending 4081', 'reference' => 'WS-TEST',
        ]);
    }

    /** Shaped like the examples in Paystack's documentation. */
    private function dispute(string $event = 'create', array $changes = [], string $reference = 'WS-TEST')
    {
        $body = json_encode(['event' => "charge.dispute.{$event}", 'data' => $changes + [
            'id' => 358950, 'refund_amount' => 1_025_381, 'currency' => 'NGN', 'status' => 'awaiting-merchant-feedback', 'resolution' => null,
            'transaction' => ['id' => 896467688, 'reference' => $reference, 'amount' => 1_025_381, 'currency' => 'NGN'],
            'transaction_reference' => null, 'category' => 'chargeback', 'dueAt' => '2026-12-27T03:00:00.000Z', 'resolvedAt' => null,
        ]]);

        return $this->call('POST', '/api/v1/webhooks/paystack/subscription', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk'),
        ], $body);
    }

    private function campaign(array $changes = []): Campaign
    {
        return Campaign::factory()->create($changes + [
            'user_id' => $this->user->id, 'message' => 'Hello', 'spintax_message' => 'Hello', 'status' => 'scheduled', 'dispatch_at' => now()->addDay(),
            'recipient_type' => 'manual', 'phone_numbers' => ['08030000001', '08030000002'], 'total_recipients' => 2, 'is_recurring' => false,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]);
    }

    private function frozen(): bool
    {
        return User::isFrozen($this->user->id);
    }

    public function test_a_dispute_freezes_the_customer_and_tells_the_team_once(): void
    {
        $scheduled = $this->campaign();
        $finished = $this->campaign(['status' => 'completed']);
        $someoneElse = Campaign::factory()->create(['status' => 'scheduled']);

        $this->dispute()->assertOk();
        $this->dispute()->assertOk();
        $this->dispute('remind')->assertOk();

        $this->assertTrue($this->frozen());
        $this->assertSame(['paused', 'completed', 'scheduled'], [$scheduled->fresh()->status, $finished->fresh()->status, $someoneElse->fresh()->status]);
        $this->assertSame(1, PaymentDispute::count());
        $this->assertSame(100_000, $this->user->fresh()->wallet_balance_kobo);

        $email = $this->email('Respond within 16 hours: ₦10,253.81 payment disputed', 'team@example.com');
        $this->assertSays($email, 'bisi@example.com', 'WS-TEST', 'Card ending 4081', '₦10,253.81', '27 Dec 2026, 4:00 AM', 'within 16 hours', 'counts as accepted', '₦1,000.00');
        $this->assertStringNotContainsString('<Adeyemi>', $email->getHtmlBody());
        $this->assertLinksTo($email, route('admin.disputes.index'));
    }

    public function test_a_frozen_customer_cannot_send_or_top_up(): void
    {
        $paused = $this->campaign(['status' => 'paused']);
        $this->dispute();
        $this->actingAs($this->user->fresh());
        $form = ['name' => 'Menu', 'message' => 'Hello', 'recipient_type' => 'manual', 'phone_numbers' => ['08030000001'], 'route' => 'promotional'];

        $this->post(route('single-sms.store'), ['route' => 'promotional', 'recipient_type' => 'manual', 'phone_number' => '08030000001', 'message' => 'Hi'])
            ->assertSessionHas('error', fn ($error) => str_contains($error, 'on hold'));
        foreach ([['dispatch_now' => true], ['dispatch_now' => false, 'dispatch_at' => now()->addDay()->format('Y-m-d H:i')]] as $when) {
            CampaignDraft::of($this->user)->put($form + $when);
            $this->post(route('campaigns.store'))->assertSessionHas('error', fn ($error) => str_contains($error, 'on hold'));
        }
        $this->post(route('campaigns.create.test'), ['phone' => '08030000001'])->assertSessionHasErrors('phone');
        $this->post(route('campaigns.restart', $paused))->assertSessionHas('error', fn ($error) => str_contains($error, 'on hold'));

        $this->get(route('billing.top-up.create'))->assertRedirect(route('billing.index'));
        $this->post(route('billing.top-up.store'), ['amount_kobo' => 500_000])->assertRedirect(route('billing.index'))->assertSessionHas('error');
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertSame([1, 0, 1], [Campaign::count(), CampaignLog::count(), Transaction::count()]);
        $this->assertSame([100_000, 0], [$this->user->fresh()->wallet_balance_kobo, $this->user->fresh()->wallet_held_kobo]);
        $this->assertSame('paused', $paused->fresh()->status);
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->whereNot('auth.user.wallet_frozen_at', null));
    }

    public function test_a_campaign_going_out_stops_and_carries_on_after_without_repeats(): void
    {
        Queue::fake();
        $campaign = $this->campaign(['status' => 'processing', 'dispatch_at' => now(), 'message' => 'Hi', 'spintax_message' => 'Hi']);
        app()->call([new SendCampaignSms($campaign), 'handle']);
        $batch = $campaign->smsBatches()->sole();
        $held = $this->user->fresh()->wallet_held_kobo;

        $this->dispute();
        app()->call([new SubmitSmsBatch($batch->fresh()), 'handle']);
        // A job that had already read the campaign as running.
        $campaign->fresh()->update(['status' => 'processing']);
        app()->call([new SubmitSmsBatch($batch->fresh()), 'handle']);

        $this->assertSame('paused', $campaign->fresh()->status);
        $this->assertSame(SmsBatchStatus::Queued, $batch->fresh()->status);

        app(DisputeService::class)->unfreeze($this->user, $this->admin());
        $this->actingAs($this->user->fresh())->post(route('campaigns.restart', $campaign))->assertSessionHas('success');
        app()->call([new SendCampaignSms($campaign), 'handle']);
        app()->call([new SubmitSmsBatch($batch->fresh()), 'handle']);

        $this->assertSame(['completed', 2], [$campaign->fresh()->status, CampaignLog::where('status', 'sent')->count()]);
        $this->assertSame($held, $this->user->fresh()->wallet_held_kobo);
    }

    public function test_a_scheduled_campaign_started_at_the_same_moment_does_not_go_out(): void
    {
        $this->dispute();
        $campaign = $this->campaign(['status' => 'processing', 'dispatch_at' => now()]);

        SendCampaignSms::dispatchSync($campaign);

        $this->assertSame('paused', $campaign->fresh()->status);
        $this->assertSame(0, CampaignLog::count());
        $this->expectException(WalletFrozenException::class);
        app(WalletService::class)->hold($this->user->id, 100, 'x');
    }

    public function test_only_an_admin_unfreezes_and_reminders_do_not_freeze_again(): void
    {
        $this->dispute();
        $campaign = $this->campaign(['status' => 'paused']);
        $admin = $this->admin();

        $this->actingAs($this->user->fresh())->get(route('admin.disputes.index'))->assertUnauthorized();
        $this->post(route('admin.disputes.unfreeze', $this->user))->assertUnauthorized();
        $this->assertTrue($this->frozen());

        $this->actingAs($admin)->get(route('admin.disputes.index'))->assertInertia(fn ($page) => $page->component('admin/disputes/index')
            ->has('customers.data', 1)
            ->where('customers.data.0.email', 'bisi@example.com')
            ->whereNot('customers.data.0.frozen_at', null)
            ->where('customers.data.0.disputes.0.state', 'open')
            ->where('customers.data.0.disputes.0.amount_kobo', 1_025_381)
            ->missing('customers.data.0.two_factor_secret'));
        $this->post(route('admin.disputes.unfreeze', $this->user))->assertSessionHas('success');

        $this->assertFalse($this->frozen());
        $this->assertSame($admin->id, PaymentDispute::sole()->reviewed_by);
        $this->assertSame('paused', $campaign->fresh()->status);

        $this->dispute('remind')->assertOk();
        $this->assertFalse($this->frozen());

        // A second one is new, so it does.
        $this->dispute('create', ['id' => 358951])->assertOk();
        $this->assertTrue($this->frozen());
        $this->assertCount(2, $this->subjects());
    }

    public function test_the_result_is_recorded_but_never_unfreezes(): void
    {
        $this->dispute();
        $this->dispute('resolve', ['status' => 'resolved', 'resolution' => 'declined', 'resolvedAt' => '2026-12-26T20:00:00.000Z'])->assertOk();

        $this->assertSame('won', PaymentDispute::sole()->state());
        $this->assertTrue($this->frozen());
    }

    public function test_a_result_we_never_heard_the_start_of(): void
    {
        $this->dispute('resolve', ['resolution' => 'declined'])->assertOk();
        $this->assertFalse($this->frozen());

        $this->dispute('resolve', ['id' => 2, 'resolution' => 'auto-accepted'])->assertOk();
        $this->assertTrue($this->frozen());
        $this->assertSame('lost', PaymentDispute::where('paystack_id', '2')->sole()->state());
        $this->assertSays($this->email('₦10,253.81 payment taken back by the bank', 'team@example.com'), 'already closed');
    }

    public function test_a_dispute_about_something_else_changes_nothing(): void
    {
        $this->dispute(reference: 'OTHER-APP')->assertOk();
        $this->dispute('create', ['id' => null])->assertOk();
        $this->dispute('create', ['transaction' => null])->assertOk();

        $this->assertFalse($this->frozen());
        $this->assertSame([], $this->subjects());
    }

    public function test_the_freeze_stands_when_no_admin_address_is_set(): void
    {
        config(['mail.admin_address' => null]);

        $this->dispute('create', ['dueAt' => 'nonsense'])->assertOk();

        $this->assertTrue($this->frozen());
        $this->assertNull(PaymentDispute::sole()->due_at);
    }

    private function balance(): array
    {
        return [$this->user->fresh()->wallet_balance_kobo, $this->user->fresh()->wallet_held_kobo];
    }

    public function test_an_admin_takes_back_a_lost_payment_but_never_more_than_was_credited(): void
    {
        app(WalletService::class)->adjust($this->user, 1_400_000, 'More');
        $this->dispute('resolve', ['resolution' => 'merchant-accepted']);
        $recover = route('admin.disputes.recover', PaymentDispute::sole());

        $this->actingAs($this->user->fresh())->post($recover)->assertUnauthorized();
        $this->assertSame([1_500_000, 0], $this->balance());

        // The ₦10,253.81 includes a fee that never reached the wallet.
        $this->actingAs($this->admin())->post($recover)->assertSessionHas('success', fn ($text) => str_contains($text, '₦10,000.00'));
        $this->post($recover)->assertSessionHas('error');

        $this->assertSame([500_000, 0], $this->balance());
        $this->assertTrue($this->frozen());
        $entry = $this->user->walletEntries()->where('type', 'dispute')->sole();
        $this->assertSame([-1_000_000, 500_000], [$entry->amount_kobo, $entry->balance_after_kobo]);

        $this->actingAs($this->user->fresh())->get(route('billing.index', ['show' => 'top-ups']))
            ->assertInertia(fn ($page) => $page->where('entries.data.0.amount_kobo', -1_000_000)->where('entries.data.0.type', 'dispute'));
    }

    public function test_taking_back_stops_at_zero_and_gets_the_rest_when_money_returns(): void
    {
        app(WalletService::class)->hold($this->user->id, 40_000, 'On its way');
        $this->dispute('resolve', ['resolution' => 'auto-accepted']);
        $recover = route('admin.disputes.recover', PaymentDispute::sole());
        $this->actingAs($this->admin());

        $this->post($recover)->assertSessionHas('success');
        $this->assertSame([0, 40_000], $this->balance());
        $this->post($recover)->assertSessionHas('error');

        app(WalletService::class)->release($this->user->id, 40_000, 'Not delivered');
        $this->post($recover)->assertSessionHas('success');
        $this->assertSame([0, 0], $this->balance());
        $this->assertSame([100_000, 900_000], [PaymentDispute::sole()->recovered_kobo, PaymentDispute::sole()->owedKobo()]);
    }

    public function test_nothing_is_taken_unless_the_dispute_was_lost_after_the_money_arrived(): void
    {
        $this->actingAs($this->admin());

        $this->dispute();
        $this->post(route('admin.disputes.recover', PaymentDispute::sole()))->assertSessionHas('error');
        foreach (['declined', null] as $resolution) {
            $this->dispute('resolve', ['resolution' => $resolution]);
            $this->post(route('admin.disputes.recover', PaymentDispute::sole()))->assertSessionHas('error');
        }
        Transaction::query()->update(['status' => 'failed']);
        $this->dispute('resolve', ['resolution' => 'auto-accepted']);
        $this->post(route('admin.disputes.recover', PaymentDispute::sole()))->assertSessionHas('error');

        $this->assertSame([100_000, 0], $this->balance());
    }

    public function test_only_the_disputed_part_is_taken_back(): void
    {
        $this->dispute();
        $this->dispute('resolve', ['resolution' => 'merchant-accepted', 'refund_amount' => 30_000]);

        $this->actingAs($this->admin())->post(route('admin.disputes.recover', PaymentDispute::sole()));

        $this->assertSame([70_000, 0], $this->balance());
    }
}
