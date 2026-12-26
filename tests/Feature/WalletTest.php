<?php

namespace Tests\Feature;

use App\Enums\SmsRoute;
use App\Exceptions\InsufficientBalanceException;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\CampaignDraft;
use App\Models\CampaignLog;
use App\Models\SenderId;
use App\Models\SmsBatch;
use App\Models\Subscriber;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MessageRenderer;
use App\Services\Sms\DeliveryTracker;
use App\Services\Wallet\CampaignQuoteService;
use App\Services\Wallet\PaystackFee;
use App\Services\Wallet\SmsBillingService;
use App\Services\Wallet\TopUpService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 699);
        AppSettings::set(AppSettingsEnum::SHARED_SENDER_ID, 'WindSMS');
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_CORPORATE, 1200);
    }

    private function user(int $kobo = 0): User
    {
        $user = User::factory()->create();

        if ($kobo > 0) {
            app(WalletService::class)->adjust($user, $kobo, 'Test money');
        }

        return $user->fresh();
    }

    private function draft(User $user, array $data): void
    {
        CampaignDraft::updateOrCreate(['user_id' => $user->id], ['data' => $data]);
    }

    private function startTopUp(User $user, int $kobo = 500_000): Transaction
    {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
            'status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x', 'access_code' => 'x'],
        ])]);

        app(TopUpService::class)->start($user, $kobo);
        Http::assertSent(fn ($r) => $r['amount'] === PaystackFee::totalFor($kobo) && $r['currency'] === 'NGN');

        return Transaction::latest('id')->first();
    }

    private function paid(Transaction $transaction, array $data = []): array
    {
        return ['data' => $data + ['reference' => $transaction->reference, 'status' => 'success', 'amount' => $transaction->totalKobo(), 'currency' => 'NGN']];
    }

    private function webhook(array $payload, ?string $signature = null)
    {
        config(['services.paystack.secret' => 'sk_test']);
        $body = json_encode($payload + ['event' => 'charge.success']);

        return $this->call('POST', '/api/v1/webhooks/paystack/subscription', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $signature ?? hash_hmac('sha512', $body, 'sk_test'),
        ], $body);
    }

    public function test_top_up_is_credited_once_however_often_it_is_confirmed(): void
    {
        $transaction = $this->startTopUp($user = $this->user());
        $this->assertSame(0, $user->fresh()->wallet_balance_kobo);

        $this->webhook($this->paid($transaction))->assertOk();
        $this->webhook($this->paid($transaction))->assertOk();
        app(TopUpService::class)->confirm($this->paid($transaction));

        $this->assertSame(500_000, $user->fresh()->wallet_balance_kobo);
        $this->assertSame(1, $user->walletEntries()->count());
    }

    public function test_forged_webhook_is_refused(): void
    {
        $transaction = $this->startTopUp($user = $this->user());

        $this->webhook($this->paid($transaction), 'forged')->assertForbidden();
        $this->assertSame(0, $user->fresh()->wallet_balance_kobo);
    }

    public function test_underpaid_or_foreign_currency_top_up_is_not_credited(): void
    {
        foreach ([['amount' => 517_766], ['amount' => 500_000], ['currency' => 'USD'], ['status' => 'failed']] as $data) {
            $transaction = $this->startTopUp($user = $this->user());
            $this->assertFalse(app(TopUpService::class)->confirm($this->paid($transaction, $data))['success']);
            $this->assertSame(0, $user->fresh()->wallet_balance_kobo);
        }
    }

    public function test_payment_finished_after_an_hour_still_counts(): void
    {
        $transaction = $this->startTopUp($user = $this->user());
        $this->travel(2)->hours();
        $this->artisan('transactions:mark-abandoned');
        $this->assertSame('abandoned', $transaction->fresh()->status);

        app(TopUpService::class)->confirm($this->paid($transaction));

        $this->assertSame(500_000, $user->fresh()->wallet_balance_kobo);
    }

    public function test_top_up_form_and_history_page(): void
    {
        Http::fake(['api.paystack.co/*' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x']])]);
        $user = $this->user(12_345);

        $this->post(route('billing.top-up.store'), ['amount_kobo' => 500_000])->assertRedirect(route('login'));
        $this->actingAs($user)->post(route('billing.top-up.store'), ['amount_kobo' => 9_999])->assertSessionHasErrors('amount_kobo');
        $this->post(route('billing.top-up.store'), ['amount_kobo' => 500_000])->assertRedirect('https://checkout.paystack.com/x');

        $this->user(999);
        $this->get(route('billing.index'))->assertInertia(fn ($page) => $page
            ->where('balanceKobo', 12_345)->where('prices.promotional', 699)
            ->has('entries.data', 1)->where('entries.data.0.amount_kobo', 12_345)
            ->where('unfinished.amount_kobo', 500_000));
    }

    public function test_the_same_money_cannot_be_held_twice(): void
    {
        $wallet = app(WalletService::class);
        $user = $this->user(1000);
        $wallet->hold($user->id, 700, 'first');

        try {
            $wallet->hold($user->id, 700, 'second');
            $this->fail('The second hold should have been refused.');
        } catch (InsufficientBalanceException $e) {
            $this->assertStringContainsString('₦7.00', $e->getMessage());
            $this->assertStringContainsString('at least ₦4.00', $e->getMessage());
        }

        $this->assertSame([300, 700], [$user->fresh()->wallet_balance_kobo, $user->fresh()->wallet_held_kobo]);
        $this->expectException(\LogicException::class);
        $wallet->release($user->id, 701, 'too much');
    }

    public function test_quote_covers_the_worst_case(): void
    {
        $user = $this->user();
        $quote = fn (string $message, array $more = []) => app(CampaignQuoteService::class)->quote($user, $more + [
            'message' => $message, 'recipient_type' => 'manual', 'phone_numbers' => ['08030000001', '08030000002'],
        ]);

        $this->assertSame(2 * 699, $quote('Hello')['total_kobo']);
        $this->assertSame(2 * 1200, $quote('Hello', ['route' => SmsRoute::Corporate->value])['total_kobo']);
        $this->assertSame(4, $quote(str_repeat('a', 161))['pages']);
        // One long option, or one with an emoji, sets the price for all.
        $this->assertSame(4, $quote('{Hi|'.str_repeat('a', 161).'}')['pages']);
        $this->assertSame(4, $quote('{Hi|😀} '.str_repeat('a', 80))['pages']);
        // Nested options.
        $this->assertSame(4, $quote('{Hi|{b|'.str_repeat('a', 100).'}'.str_repeat('c', 61).'}')['pages']);
    }

    public function test_quote_counts_each_personalised_message(): void
    {
        $user = $this->user();
        $tag = Tag::factory()->create(['user_id' => $user->id]);

        foreach (['Ada', 'Ọlábísí', str_repeat('x', 100)] as $i => $name) {
            Subscriber::factory()->create(['user_id' => $user->id, 'name' => $name, 'phone_number' => "0803000000{$i}"])->tags()->attach($tag);
        }

        $quote = app(CampaignQuoteService::class)->quote($user, [
            'message' => 'Hi {name} '.str_repeat('a', 80), 'recipient_type' => 'tags', 'tag_ids' => [$tag->id],
        ]);

        // One page, two for the accented name, two for the long one.
        $this->assertSame([3, 5, 2], [$quote['recipients'], $quote['pages'], $quote['max_pages_per_message']]);
    }

    public function test_campaign_to_a_tag_can_be_quoted_and_sent_over_http(): void
    {
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        $user = $this->user(1000);
        $tag = Tag::factory()->create(['user_id' => $user->id]);
        $foreign = Tag::factory()->create();
        $this->actingAs($user)->post(route('subscribers.store'), ['name' => 'Ada', 'phone_number' => '08030000001', 'tag_ids' => [$tag->id]])
            ->assertSessionHasNoErrors();
        $form = ['name' => 'Tagged', 'message' => 'Hi {name}', 'recipient_type' => 'tags', 'tag_ids' => [$tag->id], 'dispatch_now' => true];

        $this->draft($user, ['tag_ids' => [$foreign->id]] + $form);
        $this->post(route('campaigns.store'))->assertSessionHasErrors('tag_ids.0');

        $this->draft($user, $form);
        $this->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page->where('quote.recipients', 1)->where('quote.total_kobo', 699));
        $this->post(route('campaigns.store'))->assertSessionHasNoErrors()->assertRedirect(route('campaigns.sent', Campaign::sole()));
        $this->assertSame('Hi Ada', CampaignLog::sole()->message_sent);
    }

    public function test_quote_is_never_below_the_real_cost(): void
    {
        $renderer = app(MessageRenderer::class);
        mt_srand(7);
        $pieces = ['hello ', '€', 'ọ', '😀', str_repeat('b', 50), '{name}', '[x]'];

        for ($i = 0; $i < 300; $i++) {
            $part = function (int $depth) use (&$part, $pieces) {
                $text = '';
                for ($n = mt_rand(1, 4); $n > 0; $n--) {
                    $text .= $depth > 0 && mt_rand(0, 2) === 0
                        ? '{'.$part($depth - 1).'|'.$part($depth - 1).'}'
                        : $pieces[mt_rand(0, count($pieces) - 1)];
                }

                return $text;
            };
            $template = $part(2);
            $subscriber = new Subscriber(['name' => ['Ada', 'Ọlá', 'a|b {c}'][mt_rand(0, 2)], 'phone_number' => '080']);
            $max = $renderer->maxPages($template, $subscriber);

            for ($n = 0; $n < 5; $n++) {
                $this->assertLessThanOrEqual($max, determineNumberOfSms(1, $renderer->render($template, $subscriber)), $template);
            }
        }
    }

    public function test_campaign_is_blocked_with_the_figures_when_the_balance_is_short(): void
    {
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        $user = $this->user(1000);
        SenderId::factory()->create(['user_id' => $user->id, 'sender_id' => 'ACME', 'status' => 'approved']);
        $form = [
            'name' => 'Promo', 'message' => 'Hello', 'sender_id' => 'ACME', 'recipient_type' => 'manual',
            'phone_numbers' => ['08030000001', '08030000002'], 'dispatch_now' => true,
        ];

        $this->draft($user, $form);
        $this->actingAs($user)->get(route('campaigns.create.review'))->assertInertia(fn ($page) => $page
            ->where('quote.total_kobo', 1398)->where('balanceKobo', 1000)->where('shortfallKobo', 398));
        $this->post(route('campaigns.store'))->assertSessionHasErrors([
            'balance' => 'This costs ₦13.98 but your wallet has ₦10.00. Top up at least ₦3.98, then send again.',
        ]);
        $this->assertSame(0, Campaign::count());

        app(WalletService::class)->adjust($user, 398, 'Top up');
        $this->post(route('campaigns.store'))->assertSessionHasNoErrors();
        $this->assertSame(2, CampaignLog::where('status', 'sent')->count());
        $this->assertSame([0, 1398], [$user->fresh()->wallet_balance_kobo, $user->fresh()->wallet_held_kobo]);
    }

    public function test_scheduled_campaign_is_checked_again_when_it_starts(): void
    {
        $this->travelTo(now('Africa/Lagos')->setTime(12, 0));
        $user = $this->user(1398);
        $form = [
            'name' => 'Later', 'message' => 'Hello', 'recipient_type' => 'manual',
            'phone_numbers' => ['08030000001', '08030000002'], 'dispatch_at' => now('Africa/Lagos')->addHours(2)->toDateTimeString(),
        ];
        $this->draft($user, $form);
        $this->actingAs($user)->post(route('campaigns.store'))->assertSessionHasNoErrors();
        $campaign = Campaign::sole();
        $this->assertSame('scheduled', $campaign->status);
        $this->assertSame(1398, $user->fresh()->wallet_balance_kobo);

        app(WalletService::class)->hold($user->id, 1000, 'Spent elsewhere');
        $this->travel(5)->hours();
        $this->artisan('campaigns:process-recurring');

        $this->assertSame('paused', $campaign->fresh()->status);
        $this->assertSame(0, CampaignLog::count());
    }

    public function test_nothing_is_sent_while_a_route_has_no_price(): void
    {
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 0);
        $user = $this->user(10_000);
        SenderId::factory()->create(['user_id' => $user->id, 'sender_id' => 'ACME', 'status' => 'approved']);

        $this->actingAs($user)->post(route('single-sms.store'), [
            'sender_id' => 'ACME', 'recipient_type' => 'manual', 'phone_number' => '08030000001', 'message' => 'Hi',
        ])->assertSessionHas('error');

        $this->assertSame(0, CampaignLog::count());
        $this->assertSame(10_000, $user->fresh()->wallet_balance_kobo);
    }

    public function test_single_sms_is_blocked_when_short_and_refunded_when_it_fails(): void
    {
        config(['sms.fake' => false]);
        Http::fake(['*/sms/batch' => Http::response('no', 401)]);
        $user = $this->user(500);
        SenderId::factory()->create(['user_id' => $user->id, 'sender_id' => 'ACME', 'status' => 'approved']);
        $form = ['sender_id' => 'ACME', 'recipient_type' => 'manual', 'phone_number' => '08030000001', 'message' => 'Hi'];

        $this->actingAs($user)->post(route('single-sms.store'), $form)->assertSessionHasErrors('balance');
        Http::assertNothingSent();

        app(WalletService::class)->adjust($user, 500, 'Top up');
        $this->post(route('single-sms.store'), $form)->assertSessionHas('error');
        $this->assertSame([1000, 0], [$user->fresh()->wallet_balance_kobo, $user->fresh()->wallet_held_kobo]);
        $this->assertSame('refunded', CampaignLog::sole()->billing_status);
    }

    public function test_deleting_a_subscriber_does_not_strand_held_money(): void
    {
        config(['sms.fake' => false]);
        Http::fake(['*/sms/batch' => Http::response(['id' => 'b1'], 200)]);
        $user = $this->user(1000);
        SenderId::factory()->create(['user_id' => $user->id, 'sender_id' => 'ACME', 'status' => 'approved']);
        $subscriber = Subscriber::factory()->create(['user_id' => $user->id, 'phone_number' => '08030000001']);
        $this->actingAs($user)->post(route('single-sms.store'), [
            'sender_id' => 'ACME', 'recipient_type' => 'subscriber', 'subscriber_id' => $subscriber->id, 'message' => 'Hi',
        ])->assertSessionHas('success');
        $this->assertSame(699, $user->fresh()->wallet_held_kobo);

        $subscriber->delete();
        $batch = SmsBatch::sole();
        app(DeliveryTracker::class)->failed($batch, 'x');
        $log = CampaignLog::sole();
        $this->assertNull($log->subscriber_id);
        $log->update(['delivery_status' => 'undelivered']);
        app(SmsBillingService::class)->settle($batch);

        $this->assertSame([1000, 0], [$user->fresh()->wallet_balance_kobo, $user->fresh()->wallet_held_kobo]);
    }

    public function test_admin_sees_profit(): void
    {
        $user = $this->user(10_000);
        SenderId::factory()->create(['user_id' => $user->id, 'sender_id' => 'ACME', 'status' => 'approved']);
        $this->actingAs($user)->post(route('single-sms.store'), [
            'sender_id' => 'ACME', 'recipient_type' => 'manual', 'phone_number' => '08030000001', 'message' => 'Hi',
        ])->assertSessionHas('success');

        $this->actingAs(User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]))
            ->get(route('admin.pricing.index'))
            ->assertInertia(fn ($page) => $page->where('margins.0', [
                'route' => 'promotional', 'provider' => 'fake', 'pages' => 1, 'revenue_kobo' => 699, 'cost_kobo' => 300,
            ]));
        $this->actingAs($user)->get(route('admin.pricing.index'))->assertUnauthorized();
        $this->get(route('pricing'))->assertInertia(fn ($page) => $page->where('prices.corporate', 1200));
    }
}
