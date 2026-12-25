<?php

namespace App\Services;

use App\Models\CreditBand;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CreditPaymentService
{
    /**
     * Initialize a credit purchase for the given number of units.
     *
     * The applicable price band is determined from the quantity, a pending
     * transaction is recorded (anchoring the expected amount), and a Paystack
     * checkout is initialized.
     */
    public function initializeCreditPurchase(User $user, int $units): array
    {
        $band = CreditBand::findBandForUnits($units);

        if (! $band) {
            return [
                'success' => false,
                'message' => 'The minimum purchase is '.CreditBand::minimumPurchase().' credits.',
            ];
        }

        $pricePerUnit = (float) $band->price_per_unit;
        $totalAmount = round($units * $pricePerUnit, 2);

        return DB::transaction(function () use ($user, $units, $pricePerUnit, $totalAmount) {
            $reference = $this->generatePaymentReference($user->id);

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'type' => Transaction::TYPE_CREDIT_PURCHASE,
                'amount' => $totalAmount,
                'units' => $units,
                'price_per_unit' => $pricePerUnit,
                'description' => "Purchase of {$units} credits",
                'status' => Transaction::STATUS_PENDING,
                'payment_method' => 'paystack',
                'reference' => $reference,
            ]);

            $paystackResponse = $this->initializePaystackPayment($user, $transaction, $totalAmount);

            if (! $paystackResponse['success']) {
                $transaction->markAsFailed();

                throw new \Exception($paystackResponse['message'] ?? 'Unable to initialize payment');
            }

            Log::info('Credit purchase payment initialized', [
                'user_id' => $user->id,
                'transaction_id' => $transaction->id,
                'units' => $units,
                'amount' => $totalAmount,
                'reference' => $reference,
            ]);

            return [
                'success' => true,
                'transaction_id' => $transaction->id,
                'reference' => $reference,
                'authorization_url' => $paystackResponse['data']['authorization_url'],
                'access_code' => $paystackResponse['data']['access_code'],
                'amount' => $totalAmount,
                'units' => $units,
            ];
        });
    }

    /**
     * Process a successful charge (from Paystack webhook or callback).
     *
     * Verifies the paid amount against the expected amount and credits the
     * user's balance with the purchased units. Idempotent.
     */
    public function processCreditWebhook(array $payload): array
    {
        $reference = $payload['data']['reference'] ?? null;

        if (! $reference) {
            Log::error('Webhook received without reference', ['payload' => $payload]);

            return [
                'success' => false,
                'error' => 'Invalid webhook payload: missing reference',
            ];
        }

        $transaction = Transaction::where('reference', $reference)
            ->where('status', Transaction::STATUS_PENDING)
            ->first();

        if (! $transaction) {
            Log::warning('Transaction not found or already processed', ['reference' => $reference]);

            return [
                'success' => false,
                'error' => 'Transaction not found or already processed',
            ];
        }

        return DB::transaction(function () use ($transaction, $payload) {
            $webhookData = $payload['data'];
            $status = $webhookData['status'] ?? '';

            if ($status !== 'success') {
                $transaction->markAsFailed();

                Log::warning('Payment not successful', [
                    'transaction_id' => $transaction->id,
                    'reference' => $transaction->reference,
                    'status' => $status,
                ]);

                return [
                    'success' => false,
                    'error' => 'Payment was not successful',
                ];
            }

            $expectedAmount = (float) $transaction->amount * 100;
            $paidAmount = (float) ($webhookData['amount'] ?? 0);

            if ($paidAmount < $expectedAmount) {
                $transaction->markAsFailed();

                Log::warning('Payment amount mismatch', [
                    'transaction_id' => $transaction->id,
                    'expected' => $expectedAmount,
                    'paid' => $paidAmount,
                ]);

                return [
                    'success' => false,
                    'error' => 'Payment amount does not match expected amount',
                ];
            }

            // Credit the purchased units
            $user = $transaction->user;
            $user->creditCredits((float) $transaction->units);

            $transaction->markAsCompleted();

            Log::info('Credit purchase completed', [
                'transaction_id' => $transaction->id,
                'user_id' => $user->id,
                'units' => $transaction->units,
                'new_balance' => $user->credit_balance,
            ]);

            return [
                'success' => true,
                'message' => 'Credits added successfully',
                'transaction_id' => $transaction->id,
            ];
        }, 5);
    }

    /**
     * Initialize payment with Paystack
     */
    protected function initializePaystackPayment(User $user, Transaction $transaction, float $amount): array
    {
        $payload = [
            'email' => $user->email,
            'currency' => 'NGN',
            'amount' => (int) round($amount * 100),
            'reference' => $transaction->reference,
            'callback_url' => route('subscription.payment.callback'),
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
    protected function generatePaymentReference(int $userId): string
    {
        return strtoupper(sprintf(
            'CRD-%s-%s-%s',
            $userId,
            now()->format('YmdHis'),
            Str::random(6)
        ));
    }
}
