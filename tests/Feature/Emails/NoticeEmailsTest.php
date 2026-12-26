<?php

namespace Tests\Feature\Emails;

use App\Listeners\NoticeNewDevice;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\Campaign;
use App\Models\KnownDevice;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Tests\Concerns\ReadsEmails;
use Tests\TestCase;

class NoticeEmailsTest extends TestCase
{
    use ReadsEmails, RefreshDatabase;

    private const ANDROID = 'Mozilla/5.0 (Linux; Android 14; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 700);
        $this->travelTo('2026-12-26 11:00:00');
        $this->user = User::factory()->withoutTwoFactor()->create(['name' => 'Bisi Adeyemi']);
    }

    private function startTopUp(string $reference, string $status = 'pending'): Transaction
    {
        return Transaction::create([
            'user_id' => $this->user->id, 'type' => Transaction::TYPE_WALLET_TOP_UP, 'amount_kobo' => 500_000, 'fee_kobo' => 17_767,
            'description' => 'Top up', 'status' => $status, 'payment_method' => 'paystack', 'reference' => $reference,
        ]);
    }

    public function test_a_low_balance_mentions_the_next_campaign(): void
    {
        $wallet = app(WalletService::class);
        $wallet->adjust($this->user, 200_000, 'Money');
        $this->user->update(['low_balance_kobo' => 100_000]);
        Campaign::factory()->create([
            'user_id' => $this->user->id, 'name' => 'Boxing Day', 'message' => 'Hi', 'spintax_message' => null, 'versions' => null, 'recipient_type' => 'manual',
            'phone_numbers' => ['08030000001', '08030000002'], 'status' => 'scheduled', 'dispatch_at' => now()->addDay(), 'is_recurring' => false,
        ]);
        $wallet->hold($this->user->id, 115_000, 'Sale');

        $email = $this->email('Your windsms wallet is running light', $this->user->email);
        $this->assertSays($email, '₦850.00 left, about 121 offer messages.', 'Boxing Day is scheduled for 27 Dec 2026, 11:00 AM and needs about ₦14.00');
        $this->assertLinksTo($email, route('billing.top-up.create'));
        $this->assertLinksTo($email, route('billing.index'));
    }

    public function test_an_unfinished_top_up_is_mentioned_once(): void
    {
        Http::fake(['*/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'abandoned']])]);
        $this->startTopUp('WS-FIRST');
        $this->startTopUp('WS-SECOND');
        $this->travel(2)->hours();
        $this->artisan('transactions:mark-abandoned');
        $this->artisan('transactions:mark-abandoned');

        $email = $this->email("Your top-up didn't go through", $this->user->email);
        $this->assertSays($email, '₦5,000.00', '26 Dec 2026, 11:00 AM', 'WS-SECOND');
        $this->assertSame(2, Transaction::where('status', 'abandoned')->count());
    }

    public function test_a_paid_or_replaced_top_up_is_not_called_unfinished(): void
    {
        Http::fake([
            '*/verify/WS-PAID' => Http::response(['status' => true, 'data' => ['status' => 'success', 'reference' => 'WS-PAID', 'amount' => 517_767, 'currency' => 'NGN']]),
            '*/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'abandoned']]),
        ]);
        $this->startTopUp('WS-LEFT');
        $this->startTopUp('WS-PAID');
        $this->travel(2)->hours();
        $this->artisan('transactions:mark-abandoned');

        $this->assertSame(500_000, $this->user->fresh()->wallet_balance_kobo);
        $this->assertSame(['₦5,000.00 added to your windsms wallet'], $this->subjects());
    }

    public function test_the_old_address_hears_about_a_change(): void
    {
        $old = $this->user->email;
        $this->actingAs($this->user)->patch(route('profile.update'), ['name' => 'Bisi Adeyemi', 'email' => 'new@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSays($this->email('Your windsms email address was changed', $old), 'Hi Bisi,', $old, 'new@example.com', '26 Dec 2026, 11:00 AM');

        // The new one is not confirmed yet, so it gets nothing.
        $this->travel(5)->minutes();
        $this->patch(route('profile.update'), ['name' => 'Bisi Adeyemi', 'email' => 'newer@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->email('Your windsms email address was changed', $old);
    }

    public function test_two_step_sign_in_changes(): void
    {
        $disable = app(DisableTwoFactorAuthentication::class);

        // Started, never confirmed, then dropped.
        $this->user->forceFill(['two_factor_secret' => 'x', 'two_factor_recovery_codes' => 'x'])->save();
        $disable(User::find($this->user->id));
        $this->assertSame([], $this->subjects());

        $user = User::find($this->user->id);
        $user->forceFill(['two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()])->save();
        TwoFactorAuthenticationConfirmed::dispatch($user);
        $this->assertLinksTo($this->email('Two-step sign-in was turned on', $user->email), route('two-factor.show'));

        $disable(User::find($user->id));
        $this->assertSays($this->email('Two-step sign-in was turned off', $user->email), 'is now off', '26 Dec 2026, 11:00 AM');
    }

    public function test_only_a_browser_not_seen_before_is_reported(): void
    {
        $login = fn (array $cookies = []) => tap(
            $this->withCookies($cookies)->withHeader('User-Agent', self::ANDROID)->post(route('login.store'), ['email' => $this->user->email, 'password' => 'password'])->assertRedirect(),
            fn () => $this->app['auth']->guard('web')->logout(),
        )->getCookie(NoticeNewDevice::COOKIE)->getValue();

        $first = $login();
        $this->assertSame([], $this->subjects(), 'the first browser is their own');
        $this->assertSame($first, $login([NoticeNewDevice::COOKIE => $first]));
        $this->assertSame([], $this->subjects());

        $this->defaultCookies = [];
        $login();
        $email = $this->email('New sign-in to your windsms account', $this->user->email);
        $this->assertSays($email, 'Chrome on Android', '26 Dec 2026, 11:00 AM');
        $this->assertLinksTo($email, route('password.request'));
        $this->assertSame(2, KnownDevice::count());
    }

    public function test_browsers_are_named(): void
    {
        $names = [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1' => 'Safari on iPhone',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0' => 'Edge on Windows',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:133.0) Gecko/20100101 Firefox/133.0' => 'Firefox on Mac',
            'Opera/9.80 (Android; Opera Mini/8.0) Presto/2.12' => 'Opera on Android',
            '' => 'A browser',
        ];

        foreach ($names as $agent => $name) {
            $this->assertSame($name, NoticeNewDevice::describe($agent));
        }
    }
}
