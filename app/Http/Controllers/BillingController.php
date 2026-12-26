<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\Wallet\PricingService;
use App\Services\Wallet\TopUpService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BillingController extends Controller
{
    public function __construct(
        protected TopUpService $topUps
    ) {}

    public function index(Request $request, PricingService $pricing)
    {
        $user = $request->user();

        return Inertia::render('billing/index', [
            'balanceKobo' => $user->wallet_balance_kobo,
            'heldKobo' => $user->wallet_held_kobo,
            'prices' => $pricing->all(),
            'minimumKobo' => TopUpService::MIN_KOBO,
            'entries' => $user->walletEntries()
                ->latest('id')
                ->select(['id', 'type', 'amount_kobo', 'balance_after_kobo', 'description', 'campaign_id', 'created_at'])
                ->paginate(20),
            // Completed top-ups appear in the history above.
            'openPayments' => Transaction::where('user_id', $user->id)
                ->where('type', Transaction::TYPE_WALLET_TOP_UP)
                ->where('status', '!=', Transaction::STATUS_COMPLETED)
                ->latest('id')
                ->take(5)
                ->get(['id', 'amount_kobo', 'status', 'reference', 'created_at']),
        ]);
    }

    public function topUp(Request $request)
    {
        $validated = $request->validate([
            'amount_kobo' => ['required', 'integer', 'min:'.TopUpService::MIN_KOBO, 'max:'.TopUpService::MAX_KOBO],
        ], [
            'amount_kobo.min' => 'The minimum top-up is '.formatNaira(TopUpService::MIN_KOBO).'.',
            'amount_kobo.max' => 'The maximum top-up is '.formatNaira(TopUpService::MAX_KOBO).'.',
        ]);

        try {
            $result = $this->topUps->start($request->user(), (int) $validated['amount_kobo']);

            // Redirect to Paystack checkout
            return Inertia::location($result['authorization_url']);
        } catch (\Exception $e) {
            logger()->error('Wallet top-up failed to start', ['error' => $e->getMessage(), 'user_id' => $request->user()->id]);

            return back()->with('error', 'Unable to start the payment. Please try again.');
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
        $verification = $this->topUps->verifyPaymentStatus($reference);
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
            $result = $this->topUps->confirm($verification);

            logger()->info('Payment processed', [
                'user_id' => auth()->id(),
                'reference' => $reference,
                'result' => $result,
            ]);

            return $result['success']
                ? redirect()->route('billing.index')->with('success', 'Payment received. Your wallet has been topped up.')
                : redirect()->route('billing.index')->with('error', 'We could not match this payment. Please contact support if you were charged.');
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

        logger()->info('Paystack webhook Event: '.$event, ['payload' => $payload]);

        // We only process successful charge events
        if ($event === 'charge.success') {
            try {
                $result = $this->topUps->confirm($payload);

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
