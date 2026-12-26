<?php

namespace Tests\Feature;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\User;
use App\Models\WalletEntry;
use App\Notifications\OperationsAlert;
use App\Services\Admin\HealthService;
use App\Services\Admin\OperationsAlerts;
use App\Services\Admin\Signals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminOverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['sms.fake' => false, 'mail.admin_address' => 'team@example.com']);
        $this->travelTo('2026-12-26 12:00:00');
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 500);
        AppSettings::set(AppSettingsEnum::SMSLIVE247_API_KEY, 'k');
        $this->user = User::factory()->create(['name' => 'Bisi Adeyemi', 'email' => 'bisi@example.com', 'phone' => '08031112222']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]));
    }

    /** @param  array<int, array>  $logs */
    private function batch(array $logs, array $changes = [], ?User $user = null): SmsBatch
    {
        $user ??= $this->user;
        $batch = SmsBatch::create($changes + [
            'user_id' => $user->id, 'route' => 'promotional', 'provider' => 'smslive247', 'sender_id' => 'BISI', 'message' => 'Secret words',
            'message_parts' => 1, 'recipient_count' => count($logs), 'status' => 'completed', 'submitted_at' => now()->subMinutes(5),
        ]);

        foreach ($logs as $i => $log) {
            $batch->logs()->create($log + [
                'user_id' => $user->id, 'phone_number' => '0803000'.str_pad($i, 4, '0', STR_PAD_LEFT), 'message_sent' => 'Secret words', 'message_parts' => 1,
                'price_kobo' => 700, 'status' => 'sent', 'delivery_status' => 'delivered', 'billing_status' => 'charged',
            ]);
        }

        return $batch;
    }

    private const FAILED = ['status' => 'failed', 'delivery_status' => null, 'billing_status' => 'refunded', 'error_message' => 'Invalid sender ID X'];

    private function keys(): array
    {
        return array_column(app(HealthService::class)->issues(), 'key');
    }

    public function test_the_figures_add_up(): void
    {
        $this->batch([[], [], ['delivery_status' => null, 'billing_status' => 'held'], self::FAILED], ['provider_cost_kobo' => 1500]);
        $this->batch([['delivery_status' => 'unconfirmed'], ['delivery_status' => 'undelivered', 'billing_status' => 'refunded', 'provider_status' => 'DND']]);
        $this->batch([[]], ['submitted_at' => now()->subDays(10)]);
        $this->batch([[], []], ['provider' => 'fake']); // From before sending was real.
        WalletEntry::create(['user_id' => $this->user->id, 'type' => 'top_up', 'amount_kobo' => 100_000, 'balance_after_kobo' => 100_000, 'description' => 'Top up']);
        $this->user->forceFill(['wallet_balance_kobo' => 90_000, 'wallet_held_kobo' => 700])->save();

        $this->get(route('admin.overview'))->assertOk()->assertInertia(fn ($page) => $page->component('admin/overview')
            ->where('period', '7')
            // Two messages from the second batch are priced at the cost we entered.
            ->where('money', ['top_ups_kobo' => 100_000, 'top_ups' => 1, 'sales_kobo' => 2800, 'cost_kobo' => 2500, 'guessed_cost_kobo' => 1000, 'profit_kobo' => 300, 'wallets_kobo' => 90_700, 'held_kobo' => 700])
            ->where('messages', ['total' => 6, 'delivered' => 2, 'undelivered' => 1, 'failed' => 1, 'unconfirmed' => 1, 'waiting' => 1, 'refunded_kobo' => 1400])
            ->has('routes', 1)->where('routes.0.supplier', 'SMSLive247')
            ->has('reasons', 2)
            ->where('customers', ['new' => 1, 'topped_up' => 1, 'sent' => 1, 'active' => 1])
            ->where('biggest.0.spent_kobo', 2800));

        $this->get(route('admin.overview', ['period' => '30']))->assertInertia(fn ($page) => $page->where('messages.total', 7));
        $this->get(route('admin.overview', ['period' => ['x']]))->assertInertia(fn ($page) => $page->where('period', '7'));
    }

    public function test_good_customers_who_stopped_are_listed(): void
    {
        $this->batch([[], []], ['submitted_at' => now()->subDays(20)]);
        $busy = User::factory()->create();
        $this->batch([[]], ['submitted_at' => now()->subDays(20)], $busy);
        $this->batch([[]], [], $busy);

        $this->get(route('admin.overview'))->assertInertia(fn ($page) => $page->has('quiet', 1)->where('quiet.0.name', 'Bisi Adeyemi')->where('quiet.0.spent_kobo', 1400));
    }

    public function test_supplier_balances_are_watched(): void
    {
        Http::fake(['api.smslive247.com/*' => Http::sequence()->push(['credits' => '4,999.50'])->push(['credits' => 5000])->push('down', 500)]);
        $health = app(HealthService::class);

        $health->refreshBalances();
        $this->assertContains('balance:smslive247', $this->keys());
        $health->refreshBalances();
        $this->assertSame([], $this->keys());
        $health->refreshBalances();
        $this->assertSame(['balance-unknown:smslive247'], $this->keys());

        $save = fn ($value) => $this->post(route('admin.settings.update'), ['settings' => [['key' => 'low_supplier_balance', 'value' => $value]]]);
        $save('lots')->assertSessionHasErrors('settings.0.value');
        $save('200')->assertSessionHasNoErrors();
        $this->assertSame(200, AppSettings::get(AppSettingsEnum::LOW_SUPPLIER_BALANCE));
    }

    public function test_refused_and_undelivered_messages_raise_an_issue(): void
    {
        $this->batch([[], self::FAILED, self::FAILED]);
        $this->assertSame([], $this->keys(), 'Too few to mean anything');

        $this->batch([self::FAILED, self::FAILED]);
        $issue = app(HealthService::class)->issues()[0];
        $this->assertSame('4 of 5 messages to SMSLive247 failed in the last hour', $issue['title']);
        $this->assertStringContainsString('All from one customer. Main reason: Invalid sender ID X', $issue['detail']);
        $this->assertSame(route('admin.customers.show', $this->user), $issue['url']);
    }

    public function test_undelivered_messages_are_compared_with_the_week_before(): void
    {
        $lost = ['delivery_status' => 'undelivered', 'billing_status' => 'refunded'];
        $this->batch([...array_fill(0, 70, []), ...array_fill(0, 30, $lost)], ['submitted_at' => now()->subDays(2)]);
        $this->batch([...array_fill(0, 25, []), ...array_fill(0, 25, $lost)]);
        $this->assertSame([], $this->keys(), '50% is not twice the usual 30%');

        $this->batch(array_fill(0, 25, $lost));
        $this->assertSame(['undelivered:smslive247'], $this->keys());
    }

    public function test_stuck_campaigns_waiting_approvals_and_a_broken_mixer_show(): void
    {
        $campaign = fn (array $changes) => Campaign::create($changes + ['user_id' => $this->user->id, 'name' => 'Menu', 'message' => 'x', 'spintax_message' => 'x', 'recipient_type' => 'manual']);
        $campaign(['status' => 'scheduled', 'dispatch_at' => now()->subMinutes(10)]);
        $sending = $campaign(['status' => 'processing', 'planned_at' => now()]);
        $this->batch([], ['campaign_id' => $sending->id, 'status' => 'queued', 'submitted_at' => null, 'next_action_at' => now()->addHours(3)]);
        $this->assertSame([], $this->keys());

        SenderId::factory()->create(['user_id' => $this->user->id, 'status' => 'pending']);
        Signals::mixerFailed('No key');
        $this->travel(1)->hours();
        Signals::beat(Signals::WORKER);
        Signals::beat(Signals::SCHEDULER);
        $this->assertSame(['stuck', 'sender-ids', 'mixer'], $this->keys());

        Signals::mixerWorked();
        $this->assertNotContains('mixer', $this->keys());
    }

    public function test_urgent_problems_are_emailed_once(): void
    {
        Notification::fake();
        $this->batch(array_fill(0, 5, self::FAILED));
        $alerts = app(OperationsAlerts::class);

        $alerts->checkEverything();
        Notification::assertNothingSent(); // Not on a developer's copy.

        $this->app['env'] = 'production';
        $alerts->checkEverything();
        $alerts->checkEverything();
        Notification::assertSentOnDemandTimes(OperationsAlert::class, 1);
        Notification::assertSentOnDemand(OperationsAlert::class, function (OperationsAlert $mail) {
            $html = (string) $mail->toMail((object) [])->render();
            $this->assertStringContainsString('Invalid sender ID X', $html);
            $this->assertStringContainsString(route('admin.overview'), $html);

            return true;
        });
    }

    public function test_the_worker_and_the_scheduler_watch_each_other(): void
    {
        Http::fake(['api.smslive247.com/*' => Http::response(['credits' => 90_000])]);
        Notification::fake();
        $this->app['env'] = 'production';
        $this->assertSame([], $this->keys());

        $this->travel(20)->minutes();
        $this->artisan('operations:check')->assertSuccessful();
        Notification::assertSentOnDemand(OperationsAlert::class, fn ($mail) => array_column($mail->issues, 'key') === ['stopped:worker']);

        $this->travel(20)->minutes();
        event(new Looping('redis', 'default'));
        Notification::assertSentOnDemand(OperationsAlert::class, fn ($mail) => array_column($mail->issues, 'key') === ['stopped:scheduler']);
        $this->assertSame(['stopped:scheduler'], $this->keys());
    }

    public function test_customers_can_be_found_and_opened_without_showing_what_they_wrote(): void
    {
        $batch = $this->batch([[]]);
        WalletEntry::create(['user_id' => $this->user->id, 'type' => 'charge', 'amount_kobo' => -700, 'balance_after_kobo' => 0, 'description' => 'SMS to 08034567890: 1 message, 1 page at ₦7.00']);
        User::factory()->create(['name' => 'Someone Else', 'email' => 'else@example.com']);

        foreach (['bisi', 'BISI@example', '0803111'] as $text) {
            $this->get(route('admin.customers.index', ['search' => $text]))->assertInertia(fn ($page) => $page->has('customers.data', 1)->where('customers.data.0.name', 'Bisi Adeyemi'));
        }
        $this->get(route('admin.customers.index', ['filter' => 'sending']))->assertInertia(fn ($page) => $page->has('customers.data', 1));
        $this->get(route('admin.customers.index', ['filter' => 'never']))->assertInertia(fn ($page) => $page->has('customers.data', 2));
        $this->get(route('admin.customers.index', ['filter' => 'frozen']))->assertInertia(fn ($page) => $page->has('customers.data', 0));

        $this->get(route('admin.customers.show', $this->user))->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/customers/show')
                ->where('totals.spent_kobo', 700)->where('totals.messages', 1)
                ->where('wallet.0.description', 'SMS to •••7890: 1 message, 1 page at ₦7.00'))
            ->assertDontSee('Secret words')->assertDontSee($batch->logs()->value('phone_number'))->assertDontSee('08034567890');
    }

    public function test_only_admins_can_look(): void
    {
        $this->flushSession();
        $this->actingAs($this->user);

        foreach ([route('admin.overview'), route('admin.customers.index'), route('admin.customers.show', $this->user)] as $page) {
            $this->get($page)->assertUnauthorized();
        }
    }
}
