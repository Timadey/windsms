<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Notifications\TopUpNotCompleted;
use App\Services\Wallet\TopUpService;
use Illuminate\Console\Command;

class MarkAbandonedTransactions extends Command
{
    protected $signature = 'transactions:mark-abandoned {--older-than=60 : Minutes after which pending transactions are abandoned}';

    protected $description = 'Mark pending top-ups older than the threshold as abandoned, and tell their owners';

    public function handle(TopUpService $topUps): int
    {
        $abandoned = Transaction::whereIn('type', [Transaction::TYPE_WALLET_TOP_UP, Transaction::TYPE_CREDIT_PURCHASE])
            ->where('status', Transaction::STATUS_PENDING)
            ->where('created_at', '<=', now()->subMinutes((int) $this->option('older-than')))
            ->get()
            // Paystack may have been paid without us hearing about it.
            ->filter(fn (Transaction $t) => $t->type !== Transaction::TYPE_WALLET_TOP_UP || $topUps->refresh($t)->isPending());

        $abandoned->each->markAsAbandoned();

        $abandoned->where('type', Transaction::TYPE_WALLET_TOP_UP)
            ->where('created_at', '>=', now()->subDay()) // Older ones are no longer news.
            ->groupBy('user_id')
            ->map(fn ($tries) => $tries->sortBy('id')->last())
            ->reject(fn (Transaction $last) => $this->paidSince($last))
            ->each(fn (Transaction $last) => $last->user->notify(new TopUpNotCompleted($last)));

        $this->info("Marked {$abandoned->count()} pending transaction(s) as abandoned.");

        return self::SUCCESS;
    }

    /** They tried again and it worked, or are trying right now. */
    private function paidSince(Transaction $transaction): bool
    {
        return Transaction::where('user_id', $transaction->user_id)
            ->where('id', '>', $transaction->id)
            ->whereIn('status', [Transaction::STATUS_COMPLETED, Transaction::STATUS_PENDING])
            ->exists();
    }
}
