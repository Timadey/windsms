<?php

namespace Tests\Feature;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\LowWalletBalance;
use App\Services\Wallet\PaystackFee;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TopUpTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 699);
        AppSettings::set(AppSettingsEnum::SHARED_SENDER_ID, 'WindSMS');
        $this->actingAs($this->user = User::factory()->create());
    }

    private function payment(array $attributes = []): Transaction
    {
        static $n = 0;

        return Transaction::create($attributes + [
            'user_id' => $this->user->id, 'type' => Transaction::TYPE_WALLET_TOP_UP, 'amount_kobo' => 1_000_000, 'fee_kobo' => 25_381,
            'description' => 'Top up', 'status' => 'pending', 'payment_method' => 'paystack', 'reference' => 'WS-TEST'.$n++,
        ]);
    }

    private function paystackSays(array $data): void
    {
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => $data + ['currency' => 'NGN']])]);
    }

    /** What Paystack itself takes from a charge. */
    private function paystackTakes(int $charged): int
    {
        return min(200_000, (int) ceil($charged * 0.015) + ($charged >= 250_000 ? 10_000 : 0));
    }

    public function test_the_whole_amount_is_left_after_paystack_takes_its_fee(): void
    {
        $this->assertSame(25_381, PaystackFee::on(1_000_000));
        $this->assertSame(3_046, PaystackFee::on(200_000), 'no ₦100 on small payments');
        $this->assertSame(200_000, PaystackFee::on(20_000_000), 'capped');

        foreach ([10_000, 199_999, 246_249, 246_250, 246_251, 249_999, 250_000, 250_001, 12_466_600, 12_466_700, 12_500_000, 500_000_000, ...range(240_000, 260_000, 37)] as $kobo) {
            $total = PaystackFee::totalFor($kobo);
            $left = $total - $this->paystackTakes($total);

            $this->assertGreaterThanOrEqual($kobo, $left, "short on {$kobo}");
            $this->assertLessThanOrEqual($kobo + 2, $left, "overcharged on {$kobo}");
        }
    }

    public function test_paystack_is_asked_for_the_amount_plus_the_fee(): void
    {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x']])]);

        $this->post(route('billing.top-up.store'), ['amount_kobo' => 1_000_000, 'return_to' => 'draft'])->assertRedirect('https://checkout.paystack.com/x');

        $payment = Transaction::sole();
        $this->assertSame([1_000_000, 25_381, 'draft'], [$payment->amount_kobo, $payment->fee_kobo, $payment->return_to]);
        Http::assertSent(fn ($request) => $request['amount'] === 1_025_381);
    }

    public function test_the_payment_page_waits_then_shows_a_receipt(): void
    {
        $payment = $this->payment(['return_to' => 'draft']);
        $this->paystackSays(['status' => 'abandoned', 'reference' => $payment->reference]);
        $this->get(route('subscription.payment.callback', ['reference' => $payment->reference]))->assertRedirect(route('billing.top-up.show', $payment->reference));
        $this->get(route('billing.top-up.show', $payment->reference))->assertInertia(fn ($page) => $page->component('billing/payment')->where('payment.state', 'waiting'));

        // Reloads in quick succession do not each call Paystack.
        $this->get(route('billing.top-up.show', $payment->reference));
        Http::assertSentCount(1);

        $this->travel(5)->seconds();
        Http::swap(new Factory);
        $this->paystackSays(['status' => 'success', 'reference' => $payment->reference, 'amount' => 1_025_381, 'channel' => 'card', 'authorization' => ['last4' => '4081']]);

        $this->get(route('billing.top-up.show', $payment->reference))->assertInertia(fn ($page) => $page
            ->where('payment.state', 'done')->where('payment.paid_with', 'Card ending 4081')->where('payment.total_kobo', 1_025_381)
            ->where('newBalanceKobo', 1_000_000)->where('messages', 1430)->where('next.label', 'Back to my campaign'));

        $this->get(route('billing.index'))->assertInertia(fn ($page) => $page->where('entries.data.0.payment.fee_kobo', 25_381));
    }

    public function test_a_failed_payment_says_so_and_adds_nothing(): void
    {
        $payment = $this->payment();
        $this->paystackSays(['status' => 'failed', 'reference' => $payment->reference]);

        $this->get(route('billing.top-up.show', $payment->reference))->assertInertia(fn ($page) => $page->where('payment.state', 'failed'));
        $this->assertSame(0, $this->user->fresh()->wallet_balance_kobo);
    }

    public function test_payments_and_campaigns_of_other_people_stay_hidden(): void
    {
        $other = User::factory()->create();
        $payment = $this->payment(['user_id' => $other->id]);
        $theirs = Campaign::factory()->create(['user_id' => $other->id]);
        $mine = Campaign::factory()->create(['user_id' => $this->user->id]);

        $this->get(route('billing.top-up.show', $payment->reference))->assertNotFound();
        $this->get(route('billing.top-up.create', ['return' => "campaign:{$theirs->id}"]))->assertInertia(fn ($page) => $page->where('returnTo', null));
        $this->get(route('billing.top-up.create', ['return' => "campaign:{$mine->id}", 'amount' => 5]))->assertInertia(fn ($page) => $page
            ->where('returnTo', "campaign:{$mine->id}")->where('amountKobo', 10_000));
    }

    public function test_history_shows_one_refund_line_a_day_per_campaign(): void
    {
        $wallet = app(WalletService::class);
        $campaign = Campaign::factory()->create(['user_id' => $this->user->id]);
        $wallet->adjust($this->user, 100_000, 'Bonus');
        $wallet->hold($this->user->id, 6_990, 'Sale', $campaign, 10);
        $wallet->release($this->user->id, 699, 'Refund', $campaign, 1);
        $wallet->release($this->user->id, 1_398, 'Refund', $campaign, 2);

        $this->get(route('billing.index', ['show' => 'spending']))->assertInertia(fn ($page) => $page->has('entries.data', 2)
            ->where('entries.data.0.amount_kobo', 2_097)->where('entries.data.0.messages', fn ($n) => (int) $n === 3)
            ->where('entries.data.1.amount_kobo', -6_990));
        $this->get(route('billing.index', ['show' => 'top-ups']))->assertInertia(fn ($page) => $page->has('entries.data', 1));
    }

    public function test_the_reminder_is_sent_once_when_the_balance_crosses_the_limit(): void
    {
        Notification::fake();
        $wallet = app(WalletService::class);
        $wallet->adjust($this->user, 300_000, 'Money');
        $this->put(route('billing.reminder'), ['low_balance_kobo' => 200_000])->assertSessionHasNoErrors();

        $wallet->hold($this->user->id, 50_000, 'Still above');
        Notification::assertNothingSent();
        $wallet->hold($this->user->id, 100_000, 'Crosses');
        $wallet->hold($this->user->id, 10_000, 'Already below');

        Notification::assertSentToTimes($this->user, LowWalletBalance::class, 1);

        $this->put(route('billing.reminder'), ['low_balance_kobo' => null])->assertSessionHasNoErrors();
        $this->assertNull($this->user->fresh()->low_balance_kobo);
    }
}
