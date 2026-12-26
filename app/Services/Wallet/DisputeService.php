<?php

namespace App\Services\Wallet;

use App\Models\Campaign;
use App\Models\PaymentDispute;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\PaymentDisputed;
use App\Notifications\TeamEmail;
use App\Services\Api\EventRecorder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * A disputed top up is money that may be taken back after it was spent, so
 * the customer is stopped until an admin has looked at it.
 */
class DisputeService
{
    public function __construct(private WalletService $wallet, private EventRecorder $events) {}

    /**
     * Handle charge.dispute.create, .remind and .resolve. Any of them can
     * arrive first or more than once; only news of a new dispute freezes, so
     * reminders don't undo an admin's decision to unfreeze.
     */
    public function handle(array $payload): void
    {
        $data = $payload['data'] ?? [];
        $id = $data['id'] ?? null;
        $reference = $data['transaction']['reference'] ?? $data['transaction_reference'] ?? null;
        $payment = is_string($reference)
            ? Transaction::where('reference', $reference)->where('type', Transaction::TYPE_WALLET_TOP_UP)->first()
            : null;

        if (! is_scalar($id) || ! $payment) {
            Log::warning('Dispute does not match any top up', ['dispute' => $id, 'reference' => $reference]);

            return;
        }

        $resolved = ($payload['event'] ?? null) === 'charge.dispute.resolve';

        DB::transaction(function () use ($data, $id, $payment, $resolved) {
            $dispute = PaymentDispute::createOrFirst(['paystack_id' => (string) $id], [
                'user_id' => $payment->user_id,
                'transaction_id' => $payment->id,
                'amount_kobo' => (int) ($data['refund_amount'] ?? 0) ?: $payment->totalKobo(),
                'category' => $data['category'] ?? null,
            ]);

            if ($due = $this->time($data['dueAt'] ?? null)) {
                $dispute->due_at = $due;
            }

            if ($resolved) {
                $dispute->resolved_at ??= $this->time($data['resolvedAt'] ?? null) ?? now();
                $dispute->resolution = $data['resolution'] ?? null;
                // They can settle for less than was first claimed.
                $dispute->amount_kobo = (int) ($data['refund_amount'] ?? 0) ?: $dispute->amount_kobo;
            }

            $dispute->save();

            if (! $dispute->wasRecentlyCreated || $dispute->state() === 'won') {
                return;
            }

            $this->freeze($payment->user_id);
            Log::warning('Wallet frozen after a disputed payment', ['user_id' => $payment->user_id, 'dispute' => $dispute->id]);
            // The freeze must stand even if the email cannot be queued.
            DB::afterCommit(fn () => rescue(fn () => TeamEmail::toTeam(new PaymentDisputed($dispute))));
        }, 3);
    }

    /**
     * Campaigns stay paused: by now they may be out of date, so the customer
     * sends the ones they still want.
     */
    public function unfreeze(User $user, User $admin): void
    {
        DB::transaction(function () use ($user, $admin) {
            $user->forceFill(['wallet_frozen_at' => null])->save();

            if ($user->wasChanged('wallet_frozen_at')) {
                $this->events->account($user->id, 'wallet.unfrozen', ['object' => 'wallet', 'frozen' => false]);
            }

            PaymentDispute::where('user_id', $user->id)->whereNull('reviewed_at')
                ->update(['reviewed_at' => now(), 'reviewed_by' => $admin->id]);
        });

        Log::info('Wallet unfrozen', ['user_id' => $user->id, 'admin_id' => $admin->id]);
    }

    /**
     * Once the bank has taken a payment back, take what is left of it out of
     * the wallet too. Can be repeated, as money set aside may come back later.
     *
     * @return int what was taken
     */
    public function recover(PaymentDispute $dispute, User $admin): int
    {
        return DB::transaction(function () use ($dispute, $admin) {
            $dispute = PaymentDispute::with('transaction')->lockForUpdate()->findOrFail($dispute->id);
            $owed = $dispute->owedKobo();
            $taken = $owed > 0
                ? $this->wallet->takeBack($dispute->user_id, $owed, "Disputed payment: {$dispute->transaction->reference}, returned by the bank")
                : 0;

            if ($taken > 0) {
                $dispute->increment('recovered_kobo', $taken);
                Log::info('Disputed payment taken out of the wallet', ['dispute' => $dispute->id, 'kobo' => $taken, 'admin_id' => $admin->id]);
            }

            return $taken;
        });
    }

    private function freeze(int $userId): void
    {
        if (User::whereKey($userId)->whereNull('wallet_frozen_at')->update(['wallet_frozen_at' => now()])) {
            $this->events->account($userId, 'wallet.frozen', ['object' => 'wallet', 'frozen' => true]);
        }

        // One already going out stops here too, and can carry on later.
        Campaign::where('user_id', $userId)->whereIn('status', ['scheduled', 'processing'])->update(['status' => 'paused']);
    }

    private function time(mixed $value): ?Carbon
    {
        return is_string($value) ? rescue(fn () => Carbon::parse($value)->setTimezone(config('app.timezone')), report: false) : null;
    }
}
