<?php

namespace Tests\Feature;

use App\Models\BalanceChange;
use App\Models\User;
use App\Models\WalletEntry;
use App\Services\Wallet\WalletService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\ReadsEmails;
use Tests\TestCase;

class BalanceChangeTest extends TestCase
{
    use ReadsEmails, RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    private User $customer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.admin_address' => 'team@example.com']);
        $this->customer = User::factory()->create(['name' => 'Bisi <Adeyemi>', 'email' => 'bisi@example.com']);
        $this->app->make(WalletService::class)->adjust($this->customer, 100_000, 'Money');
        $this->admin = $this->admin();
        $this->actingAs($this->admin);
    }

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'password' => 'right-password', 'two_factor_confirmed_at' => now(), 'two_factor_secret' => Fortify::currentEncrypter()->encrypt(self::SECRET)]);
    }

    private function code(): string
    {
        cache()->flush(); // A real admin waits for the next code instead.

        return (new Google2FA)->getCurrentOtp(self::SECRET);
    }

    private function change(array $changes = [], ?User $customer = null)
    {
        return $this->post(route('admin.customers.balance', $customer ?? $this->customer), $changes + [
            'request_key' => (string) Str::uuid(), 'direction' => 'add', 'amount_kobo' => 50_050, 'reason' => 'Bank transfer received',
            'note' => 'Ref 123', 'password' => 'right-password', 'code' => $this->code(),
        ]);
    }

    private function assertUntouched(): void
    {
        $this->assertSame(100_000, $this->customer->fresh()->wallet_balance_kobo);
        $this->assertSame(1, WalletEntry::count());
        $this->assertSame(0, BalanceChange::count());
    }

    public function test_adding_and_deducting_is_in_the_history_and_the_record(): void
    {
        $this->change()->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->change(['direction' => 'deduct', 'amount_kobo' => 150_050, 'reason' => 'Added by mistake', 'note' => null])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->customer->fresh()->wallet_balance_kobo);
        [$added, $deducted] = BalanceChange::orderBy('id')->get()->all();
        $this->assertSame([50_050, 100_000, 150_050], [$added->amount_kobo, $added->balance_before_kobo, $added->balance_after_kobo]);
        $this->assertSame([-150_050, 150_050, 0], [$deducted->amount_kobo, $deducted->balance_before_kobo, $deducted->balance_after_kobo]);
        $this->assertSame([$this->admin->id, $this->admin->email, 'bisi@example.com', '127.0.0.1', 'Ref 123'], [$added->admin_id, $added->admin_email, $added->user_email, $added->ip_address, $added->note]);
        $this->assertSame(-150_050, WalletEntry::find($deducted->wallet_entry_id)->amount_kobo);

        $this->get(route('admin.balance-changes.index', ['customer' => $this->customer->id]))->assertInertia(fn ($page) => $page
            ->component('admin/balance-changes/index')->has('changes.data', 2)->where('changes.data.0.reason', 'Added by mistake')->where('customer.name', 'Bisi <Adeyemi>'));

        $email = $this->email('₦500.50 was added to your wallet', 'bisi@example.com');
        $this->assertSays($email, 'Hi Bisi, the windsms team added ₦500.50', 'Bank transfer received', '₦1,500.50');
        $this->assertStringNotContainsString('Ref 123', $email->getTextBody().$email->getHtmlBody());
        $this->email('₦1,500.50 was deducted from your wallet', 'bisi@example.com');
        $this->assertSays($this->email("₦500.50 added to a customer's balance", 'team@example.com'), 'Bisi <Adeyemi>', $this->admin->email, 'Ref 123', '127.0.0.1');

        $this->flushSession();
        $this->actingAs($this->customer)->get(route('billing.index'))->assertInertia(fn ($page) => $page
            ->where('entries.data.0.type', 'adjustment')->where('entries.data.0.amount_kobo', -150_050)->where('entries.data.0.description', 'Added by mistake')
            ->missing('entries.data.0.note'))->assertDontSee('Ref 123');
    }

    public function test_the_password_and_a_fresh_code_are_both_needed(): void
    {
        $this->change(['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->change(['code' => '000000'])->assertSessionHasErrors('code');
        $this->change(['code' => ''])->assertSessionHasErrors('code');
        $this->assertUntouched();

        $code = $this->code();
        $this->change(['code' => $code])->assertSessionHasNoErrors();
        $this->post(route('admin.customers.balance', $this->customer), [
            'request_key' => (string) Str::uuid(), 'direction' => 'add', 'amount_kobo' => 100, 'reason' => 'Again', 'password' => 'right-password', 'code' => $code,
        ])->assertSessionHasErrors('code');
        $this->assertSame(1, BalanceChange::count());
    }

    public function test_the_same_form_sent_twice_counts_once(): void
    {
        $key = (string) Str::uuid();
        $this->change(['request_key' => $key])->assertSessionHasNoErrors();
        $this->change(['request_key' => $key, 'code' => '000000'])->assertSessionHasNoErrors();
        $this->assertSame(150_050, $this->customer->fresh()->wallet_balance_kobo);
        $this->assertSame(1, BalanceChange::count());
    }

    public function test_the_limits_hold(): void
    {
        $this->change(['amount_kobo' => 500_001])->assertSessionHasErrors(['amount_kobo' => 'One change can be up to ₦5,000.00.']);
        $this->assertUntouched();

        config(['wallet.admin_change' => ['max_kobo' => 60_000, 'daily_kobo' => 100_000]]);
        $this->change(['amount_kobo' => 60_001])->assertSessionHasErrors('amount_kobo');
        $this->change(['amount_kobo' => -500])->assertSessionHasErrors('amount_kobo');
        $this->change(['amount_kobo' => '1.5'])->assertSessionHasErrors('amount_kobo');
        $this->change([], $this->admin)->assertSessionHasErrors('amount_kobo'); // Nobody pays themselves.
        $this->assertSame(0, $this->admin->fresh()->wallet_balance_kobo);
        $this->assertUntouched();

        $this->travel(2)->minutes();
        $this->change(['amount_kobo' => 60_000, 'direction' => 'deduct'])->assertSessionHasNoErrors();
        $this->change(['amount_kobo' => 40_001])->assertSessionHasErrors('amount_kobo'); // Both ways count.
        $this->travel(25)->hours();
        $this->change(['amount_kobo' => 40_001, 'direction' => 'deduct'])->assertSessionHasErrors(['amount_kobo' => 'They only have ₦400.00 to deduct from. Money set aside for messages on their way cannot be taken.']);
        $this->change(['amount_kobo' => 40_001])->assertSessionHasNoErrors();
    }

    public function test_an_admin_can_change_fifty_thousand_naira_a_day(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->change(['amount_kobo' => 500_000])->assertSessionHasNoErrors();
        }
        $this->change(['amount_kobo' => 100])->assertSessionHasErrors(['amount_kobo' => 'You can change up to ₦50,000.00 in 24 hours, and have ₦0.00 left.']);
        $this->assertSame(10, BalanceChange::count());
    }

    public function test_guessing_is_slowed_down(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->change(['password' => 'wrong'])->assertSessionHasErrors('password');
        }
        // The limiter lives in the cache, so do not clear it on the last try.
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('admin.customers.balance', $this->customer), ['password' => 'wrong']);
        }
        $this->post(route('admin.customers.balance', $this->customer), ['password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_only_admins_with_two_step_sign_in_get_near_it(): void
    {
        foreach ([[$this->customer, 401], [User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => null]), 302]] as [$user, $status]) {
            $this->flushSession();
            $this->actingAs($user);
            $this->change()->assertStatus($status);
            $this->get(route('admin.balance-changes.index'))->assertStatus($status);
        }
        $this->assertUntouched();
    }

    public function test_the_record_cannot_be_changed_and_outlives_the_account(): void
    {
        $this->change()->assertSessionHasNoErrors();
        foreach (['update' => [['reason' => 'x']], 'delete' => []] as $action => $with) {
            try {
                DB::transaction(fn () => DB::table('balance_changes')->{$action}(...$with));
                $this->fail("The database allowed {$action}.");
            } catch (QueryException $e) {
                $this->assertStringContainsString('append only', $e->getMessage());
            }
        }

        $this->customer->delete();
        $this->assertSame('bisi@example.com', BalanceChange::sole()->user_email);
        $this->get(route('admin.balance-changes.index'))->assertOk();
    }
}
