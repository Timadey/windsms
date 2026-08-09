<?php

namespace App\Http\Controllers;

use App\Models\CreditBand;
use App\Models\Transaction;
use App\Services\CreditPaymentService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BillingController extends Controller
{
    public function __construct(
        protected CreditPaymentService $paymentService
    ) {}

    public function index()
    {
        $user = auth()->user();

        // Get available price bands
        $creditBands = CreditBand::active()->get()->map(function ($band) {
            return [
                'id' => $band->id,
                'min_units' => $band->min_units,
                'price_per_unit' => $band->price_per_unit,
            ];
        });

        // Get recent transactions
        $transactions = Transaction::where('user_id', $user->id)
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'type' => $transaction->type,
                    'amount' => $transaction->amount,
                    'units' => $transaction->units,
                    'price_per_unit' => $transaction->price_per_unit,
                    'description' => $transaction->description,
                    'status' => $transaction->status,
                    'payment_method' => $transaction->payment_method,
                    'reference' => $transaction->reference,
                    'created_at' => $transaction->created_at,
                ];
            });

        return Inertia::render('billing/index', [
            'creditBalance' => $user->credit_balance,
            'creditBands' => $creditBands,
            'minimumPurchase' => CreditBand::minimumPurchase(),
            'transactions' => $transactions,
        ]);
    }

    public function purchase(Request $request)
    {
        $validated = $request->validate([
            'units' => 'required|integer|min:1',
        ]);

        try {
            $user = auth()->user();
            $units = $validated['units'];

            $result = $this->paymentService->initializeCreditPurchase($user, $units);

            if (! $result['success']) {
                return back()->with('error', $result['message']);
            }

            // Redirect to Paystack checkout
            return Inertia::location($result['authorization_url']);
        } catch (\Exception $e) {
            logger()->error('Credit purchase initialization failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return back()->with('error', 'Unable to process purchase. Please try again.');
        }
    }

    /**
     * Payment callback handler (for redirect after payment)
     */
    public function paymentCallback(Request $request)
    {
        $reference = $request->query('reference');

        if (! $reference) {
            return redirect()->route('billing.index')
                ->with('error', 'Invalid payment reference.');
        }

        logger()->info('Payment callback received', [
            'user_id' => auth()->id(),
            'reference' => $reference,
        ]);

        // Verify the payment
        $verification = $this->paymentService->verifyPaymentStatus($reference);
        logger()->info('Payment verification result', [
            'user_id' => auth()->id(),
            'reference' => $reference,
            'verification' => $verification,
        ]);

        if (! $verification['success']) {
            return redirect()->route('billing.index')
                ->with('error', 'Unable to verify payment. Please contact support if you were charged.');
        }

        $status = $verification['data']['status'] ?? 'failed';

        if ($status === 'success') {
            $result = $this->paymentService->processCreditWebhook($verification);

            logger()->info('Payment processed', [
                'user_id' => auth()->id(),
                'reference' => $reference,
                'result' => $result,
            ]);

            return redirect()->route('billing.index')
                ->with('success', 'Payment is being processed. Your credit balance will be updated shortly.');
        }

        return redirect()->route('billing.index')
            ->with('error', 'Payment was not successful. Please try again.');
    }

    /**
     * Webhook handler for Paystack
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();
        $event = $payload['event'] ?? null;

        logger()->info('Paystack webhook Event: ' . $event, ['payload' => $payload]);

        // We only process successful charge events
        if ($event === 'charge.success') {
            try {
                $result = $this->paymentService->processCreditWebhook($payload);

                logger()->info('Payment processed', [
                    'result' => $result,
                ]);
                return response()->json([
                    'success' => $result['success'],
                    'message' => $result['message'] ?? ($result['error'] ?? 'Processed'),
                ]);
            } catch (\Exception $e) {
                logger()->error('Webhook processing error', [
                    'error' => $e->getMessage(),
                    'payload' => $payload,
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'Processing error',
                ], 500);
            }
        }

        return response()->json(['message' => 'Event received']);
    }
}
