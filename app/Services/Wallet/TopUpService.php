<?php

namespace App\Services\Wallet;

use App\Exceptions\WalletFrozenException;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\WalletTopUpReceipt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TopUpService
{
    public const MIN_KOBO = 100_00;

    public const MAX_KOBO = 5_000_000_00;

    public function __construct(private WalletService $wallet) {}

    /**
     * Start a Paystack checkout for a wallet top-up.
     */
    public function start(User $user, int $kobo, ?string $returnTo = null): array
    {
        // Or the same card could be used, spent and disputed again.
        throw_if(User::isFrozen($user->id), WalletFrozenException::class);

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'type' => Transaction::TYPE_WALLET_TOP_UP,
            'amount_kobo' => $kobo,
            'fee_kobo' => PaystackFee::on($kobo),
            'return_to' => $returnTo,
            'description' => 'Wallet top-up of '.formatNaira($kobo),
            'status' => Transaction::STATUS_PENDING,
            'payment_method' => 'paystack',
            'reference' => $this->generatePaymentReference(),
        ]);

        $response = $this->initializePaystackPayment($user, $transaction);

        if (! $response['success']) {
            $transaction->markAsFailed();

            throw new \Exception($response['message'] ?? 'Unable to initialize payment');
        }

        Log::info('Wallet top-up started', ['user_id' => $user->id, 'transaction_id' => $transaction->id, 'amount_kobo' => $kobo]);

        return [
            'reference' => $transaction->reference,
            'authorization_url' => $response['data']['authorization_url'],
        ];
    }

    /**
     * Credit the wallet for a charge Paystack has confirmed, by webhook or
     * when the user returns. Both usually arrive; only the first one counts.
     */
    public function confirm(array $payload): array
    {
        $data = $payload['data'] ?? [];
        $transaction = Transaction::where('reference', $data['reference'] ?? '')
            ->where('type', Transaction::TYPE_WALLET_TOP_UP)
            ->first();

        if (! $transaction) {
            Log::warning('Top-up not found', ['reference' => $data['reference'] ?? null]);

            return ['success' => false, 'error' => 'Transaction not found'];
        }

        if ($transaction->isCompleted()) {
            return ['success' => true, 'message' => 'Already credited'];
        }

        if (($data['status'] ?? '') !== 'success') {
            return ['success' => false, 'error' => 'Payment was not successful'];
        }

        if (($data['currency'] ?? null) !== 'NGN' || (int) ($data['amount'] ?? 0) < $transaction->totalKobo()) {
            $this->markFailed($transaction);
            Log::warning('Payment amount mismatch', ['transaction_id' => $transaction->id, 'expected' => $transaction->totalKobo(), 'paid' => $data['amount'] ?? null]);

            return ['success' => false, 'error' => 'Payment amount does not match expected amount'];
        }

        DB::transaction(function () use ($transaction, $data) {
            // Paystack is the authority, so a checkout we had already given up
            // on as abandoned still counts once it is paid.
            $first = Transaction::whereKey($transaction->id)
                ->where('status', '!=', Transaction::STATUS_COMPLETED)
                ->update(['status' => Transaction::STATUS_COMPLETED, 'paid_with' => $this->paidWith($data)]) === 1;

            if ($first) {
                $this->wallet->topUp($transaction);
                // The money is in; trouble with the email must not look like trouble with the payment.
                DB::afterCommit(fn () => rescue(fn () => $transaction->user->notify(new WalletTopUpReceipt($transaction))));
                Log::info('Wallet topped up', ['user_id' => $transaction->user_id, 'transaction_id' => $transaction->id, 'amount_kobo' => $transaction->amount_kobo]);
            }
        }, 5);

        return ['success' => true, 'message' => 'Wallet topped up'];
    }

    /**
     * Ask Paystack about a payment we have not heard about yet. "Abandoned"
     * there only means the customer has not finished, so it is still open.
     */
    public function refresh(Transaction $transaction): Transaction
    {
        $result = $this->verifyPaymentStatus($transaction->reference);

        match ($result['success'] ? $result['data']['status'] ?? null : null) {
            'success' => $this->confirm($result),
            'failed', 'reversed' => $this->markFailed($transaction),
            default => null,
        };

        return $transaction->refresh();
    }

    /** Never undoes a payment that was confirmed in the meantime. */
    private function markFailed(Transaction $transaction): void
    {
        Transaction::whereKey($transaction->id)
            ->where('status', '!=', Transaction::STATUS_COMPLETED)
            ->update(['status' => Transaction::STATUS_FAILED]);
    }

    private function paidWith(array $data): ?string
    {
        $lastDigits = $data['authorization']['last4'] ?? null;

        return match ($channel = $data['channel'] ?? null) {
            null => null,
            'card' => $lastDigits ? "Card ending {$lastDigits}" : 'Card',
            'ussd' => 'USSD',
            'qr' => 'QR code',
            default => Str::of($channel)->replace('_', ' ')->ucfirst()->limit(50)->value(),
        };
    }

    /**
     * Initialize payment with Paystack
     */
    protected function initializePaystackPayment(User $user, Transaction $transaction): array
    {
        $payload = [
            'email' => $user->email,
            'currency' => 'NGN',
            'amount' => $transaction->totalKobo(),
            'reference' => $transaction->reference,
            'callback_url' => route('subscription.payment.callback'),
            'metadata' => ['cancel_action' => route('billing.top-up.show', $transaction->reference)],
        ];

        try {
            $response = Http::withToken(config('services.paystack.secret'))
                ->timeout(30)
                ->asJson()
                ->post(config('services.paystack.base_url').'/transaction/initialize', $payload);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'success' => $data['status'] ?? false,
                    'message' => $data['message'] ?? 'Payment initialized',
                    'data' => $data['data'] ?? [],
                ];
            }

            Log::error('Paystack initialization failed', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return [
                'success' => false,
                'message' => 'Unable to initialize payment with Paystack',
                'error' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error('Paystack API error', [
                'error' => $e->getMessage(),
                'transaction_id' => $transaction->id,
            ]);

            return [
                'success' => false,
                'message' => 'Payment gateway error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Verify payment status with Paystack
     */
    public function verifyPaymentStatus(string $reference): array
    {
        try {
            $response = Http::withToken(config('services.paystack.secret'))
                ->timeout(30)
                ->get(config('services.paystack.base_url').'/transaction/verify/'.$reference);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'success' => $data['status'] ?? false,
                    'message' => $data['message'] ?? 'Verification complete',
                    'data' => $data['data'] ?? [],
                ];
            }

            return [
                'success' => false,
                'message' => 'Unable to verify payment status',
                'error' => $response->json(),
            ];
        } catch (\Exception $e) {
            Log::error('Payment verification error', [
                'reference' => $reference,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Verification error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Generate unique payment reference
     */
    protected function generatePaymentReference(): string
    {
        return 'WS-'.strtoupper(Str::random(10));
    }
}
