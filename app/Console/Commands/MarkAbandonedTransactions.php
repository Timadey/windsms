<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;

class MarkAbandonedTransactions extends Command
{
    protected $signature = 'transactions:mark-abandoned {--older-than=60 : Minutes after which pending transactions are abandoned}';

    protected $description = 'Mark pending top-ups older than the threshold as abandoned';

    public function handle(): int
    {
        $minutes = (int) $this->option('older-than');

        $affected = Transaction::whereIn('type', [Transaction::TYPE_WALLET_TOP_UP, Transaction::TYPE_CREDIT_PURCHASE])
            ->where('status', Transaction::STATUS_PENDING)
            ->where('created_at', '<=', now()->subMinutes($minutes))
            ->get();

        foreach ($affected as $transaction) {
            $transaction->markAsAbandoned();
        }

        $this->info("Marked {$affected->count()} pending transaction(s) as abandoned.");

        return self::SUCCESS;
    }
}
