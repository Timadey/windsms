<?php

namespace App\Services\Wallet;

use App\Exceptions\RefusedException;
use App\Models\BalanceChange;
use App\Models\User;
use App\Notifications\BalanceChanged;
use App\Notifications\BalanceChangedByAdmin;
use App\Notifications\TeamEmail;
use Illuminate\Support\Facades\DB;

/**
 * An admin adding to or taking from a customer's wallet. The money, the
 * customer's history line and the audit record are saved together or not at all.
 */
class BalanceChangeService
{
    public function __construct(private WalletService $wallet) {}

    /**
     * @param  int  $kobo  above zero to add, below zero to deduct
     * @param  array{request_key: string, reason: string, note: ?string, ip_address: ?string, user_agent: ?string}  $details
     *
     * @throws RefusedException
     */
    public function make(User $admin, User $customer, int $kobo, array $details): BalanceChange
    {
        return DB::transaction(function () use ($admin, $customer, $kobo, $details) {
            // Always in the same order, so two changes cannot wait on each other.
            $people = User::whereKey([$admin->id, $customer->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $admin = $people[$admin->id];
            $customer = $people[$customer->id];

            if ($done = $this->alreadyMade($admin, $details['request_key'])) {
                return $done;
            }

            $this->check($admin, $customer, $kobo);

            $entry = $this->wallet->change($customer->id, $kobo, $details['reason']);
            $change = BalanceChange::create($details + [
                'admin_id' => $admin->id,
                'admin_email' => $admin->email,
                'user_id' => $customer->id,
                'user_name' => $customer->name,
                'user_email' => $customer->email,
                'wallet_entry_id' => $entry->id,
                'amount_kobo' => $kobo,
                'balance_before_kobo' => $entry->balance_after_kobo - $kobo,
                'balance_after_kobo' => $entry->balance_after_kobo,
            ]);

            // The change stands even if an email cannot be queued.
            DB::afterCommit(function () use ($customer, $change) {
                rescue(fn () => $customer->notify(new BalanceChanged($change)));
                rescue(fn () => TeamEmail::toTeam(new BalanceChangedByAdmin($change)));
            });

            return $change;
        });
    }

    /** The same form sent twice changes the balance once. */
    public function alreadyMade(User $admin, string $requestKey): ?BalanceChange
    {
        return BalanceChange::where('request_key', $requestKey)->where('admin_id', $admin->id)->first();
    }

    /** @throws RefusedException */
    public function check(User $admin, User $customer, int $kobo): void
    {
        ['max_kobo' => $most, 'daily_kobo' => $daily] = config('wallet.admin_change');

        if (! $admin->is_admin || ! $admin->two_factor_confirmed_at) {
            throw new RefusedException('not_allowed', 'Only an admin with two-step sign in can change a balance.');
        }

        if ($admin->is($customer)) {
            throw new RefusedException('not_allowed', 'You cannot change your own balance. Another admin has to do it.');
        }

        if ($kobo === 0 || abs($kobo) > $most) {
            throw new RefusedException('not_allowed', 'One change can be up to '.formatNaira($most).'.', 'amount_kobo');
        }

        if ($kobo < 0 && $customer->wallet_balance_kobo < -$kobo) {
            throw new RefusedException('not_allowed', 'They only have '.formatNaira($customer->wallet_balance_kobo).' to deduct from. Money set aside for messages on their way cannot be taken.', 'amount_kobo');
        }

        $used = (int) BalanceChange::where('admin_id', $admin->id)->where('created_at', '>', now()->subDay())->sum(DB::raw('ABS(amount_kobo)'));

        if ($used + abs($kobo) > $daily) {
            throw new RefusedException('not_allowed', 'You can change up to '.formatNaira($daily).' in 24 hours, and have '.formatNaira(max(0, $daily - $used)).' left.', 'amount_kobo');
        }
    }
}
