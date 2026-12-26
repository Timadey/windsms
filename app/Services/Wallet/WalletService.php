<?php

namespace App\Services\Wallet;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\WalletFrozenException;
use App\Models\Campaign;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WalletEntry;
use App\Notifications\LowWalletBalance;
use App\Services\Api\EventRecorder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place that changes a wallet. Amounts are positive whole kobo.
 *
 * Sending moves money from the balance to "held"; the outcome of each message
 * then either spends it or gives it back.
 */
class WalletService
{
    public function topUp(Transaction $transaction): void
    {
        $this->credit($transaction->user_id, $transaction->amount_kobo, WalletEntry::TOP_UP, 'Wallet top-up', transaction: $transaction);
    }

    /** Money from outside the admin pages, such as in tests. Admins go through change(). */
    public function adjust(User $user, int $kobo, string $description): void
    {
        $this->credit($user->id, $kobo, WalletEntry::ADJUSTMENT, $description);
    }

    /**
     * An admin's change: above zero adds, below zero deducts. Only
     * BalanceChangeService calls this, as it checks who may and keeps the record.
     *
     * @throws InsufficientBalanceException when there is less than that to deduct
     */
    public function change(int $userId, int $signedKobo, string $reason): WalletEntry
    {
        $this->assertPositive(abs($signedKobo));

        return DB::transaction(function () use ($userId, $signedKobo, $reason) {
            $changed = DB::table('users')->where('id', $userId)
                ->when($signedKobo < 0, fn ($query) => $query->where('wallet_balance_kobo', '>=', -$signedKobo))
                ->update(['wallet_balance_kobo' => DB::raw("wallet_balance_kobo + ({$signedKobo})")]);

            if ($changed !== 1) {
                throw new InsufficientBalanceException(abs($signedKobo), $this->balance($userId));
            }

            return $this->record($userId, WalletEntry::ADJUSTMENT, $signedKobo, $reason);
        });
    }

    /**
     * Take back a disputed top up, or as much of it as is left.
     *
     * @return int what was taken
     */
    public function takeBack(int $userId, int $kobo, string $description): int
    {
        $this->assertPositive($kobo);

        return DB::transaction(function () use ($userId, $kobo, $description) {
            $balance = (int) DB::table('users')->where('id', $userId)->lockForUpdate()->value('wallet_balance_kobo');
            $taken = min($kobo, $balance);

            if ($taken > 0) {
                DB::table('users')->where('id', $userId)->decrement('wallet_balance_kobo', $taken);
                $this->record($userId, WalletEntry::DISPUTE, -$taken, $description);
            }

            return $taken;
        });
    }

    /**
     * Set money aside before sending.
     *
     * @throws InsufficientBalanceException when the balance does not cover it
     * @throws WalletFrozenException while a payment dispute is being looked at
     */
    public function hold(int $userId, int $kobo, string $description, ?Campaign $campaign = null, ?int $messages = null): void
    {
        $this->assertPositive($kobo);

        DB::transaction(function () use ($userId, $kobo, $description, $campaign, $messages) {
            // Checked and taken in one statement, so two sends at the same
            // moment cannot both spend the last of the balance.
            $held = DB::table('users')->where('id', $userId)->whereNull('wallet_frozen_at')->where('wallet_balance_kobo', '>=', $kobo)->update([
                'wallet_balance_kobo' => DB::raw("wallet_balance_kobo - {$kobo}"),
                'wallet_held_kobo' => DB::raw("wallet_held_kobo + {$kobo}"),
            ]);

            if ($held !== 1) {
                throw_if(User::isFrozen($userId), WalletFrozenException::class);

                throw new InsufficientBalanceException($kobo, $this->balance($userId));
            }

            $this->record($userId, WalletEntry::CHARGE, -$kobo, $description, $campaign, messages: $messages);
            $this->remindIfLow($userId, $kobo);
        });
    }

    /** The held money has been earned. The balance was already reduced. */
    public function capture(int $userId, int $kobo): void
    {
        $this->assertPositive($kobo);
        $this->takeFromHeld($userId, $kobo, []);
    }

    public function release(int $userId, int $kobo, string $description, ?Campaign $campaign = null, ?int $messages = null): void
    {
        $this->assertPositive($kobo);

        DB::transaction(function () use ($userId, $kobo, $description, $campaign, $messages) {
            $this->takeFromHeld($userId, $kobo, ['wallet_balance_kobo' => DB::raw("wallet_balance_kobo + {$kobo}")]);
            $this->record($userId, WalletEntry::REFUND, $kobo, $description, $campaign, messages: $messages);
        });
    }

    private function credit(int $userId, int $kobo, string $type, string $description, ?Transaction $transaction = null): void
    {
        $this->assertPositive($kobo);

        DB::transaction(function () use ($userId, $kobo, $type, $description, $transaction) {
            DB::table('users')->where('id', $userId)->increment('wallet_balance_kobo', $kobo);
            $this->record($userId, $type, $kobo, $description, transaction: $transaction);
        });
    }

    private function takeFromHeld(int $userId, int $kobo, array $also): void
    {
        $taken = DB::table('users')->where('id', $userId)->where('wallet_held_kobo', '>=', $kobo)
            ->update(['wallet_held_kobo' => DB::raw("wallet_held_kobo - {$kobo}")] + $also);

        if ($taken !== 1) {
            throw new \LogicException("Wallet of user {$userId} holds less than {$kobo} kobo.");
        }
    }

    private function record(int $userId, string $type, int $signedKobo, string $description, ?Campaign $campaign = null, ?Transaction $transaction = null, ?int $messages = null): WalletEntry
    {
        return WalletEntry::create([
            'user_id' => $userId,
            'type' => $type,
            'amount_kobo' => $signedKobo,
            'balance_after_kobo' => $this->balance($userId),
            'description' => $description,
            'campaign_id' => $campaign?->id,
            'transaction_id' => $transaction?->id,
            'message_count' => $messages,
        ]);
    }

    /** Only when this spend is the one that crossed the user's own limit. */
    private function remindIfLow(int $userId, int $spentKobo): void
    {
        $user = User::find($userId);
        $limit = $user->low_balance_kobo;
        $balance = $user->wallet_balance_kobo;

        if ($limit !== null && $balance < $limit && $balance + $spentKobo >= $limit) {
            DB::afterCommit(fn () => $user->notify(new LowWalletBalance($balance)));
            app(EventRecorder::class)->account($userId, 'balance.low', ['object' => 'balance', 'balance_kobo' => $balance, 'low_balance_alert_kobo' => $limit, 'currency' => 'NGN']);
        }
    }

    private function balance(int $userId): int
    {
        return (int) DB::table('users')->where('id', $userId)->value('wallet_balance_kobo');
    }

    private function assertPositive(int $kobo): void
    {
        if ($kobo <= 0) {
            throw new InvalidArgumentException('Wallet amounts must be positive.');
        }
    }
}
