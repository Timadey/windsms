<?php

namespace App\Http\Controllers;

use App\Exceptions\WalletFrozenException;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WalletEntry;
use App\Services\Wallet\DisputeService;
use App\Services\Wallet\PaystackFee;
use App\Services\Wallet\PricingService;
use App\Services\Wallet\TopUpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class BillingController extends Controller
{
    /** What each history filter shows. */
    private const FILTERS = [
        'top-ups' => [WalletEntry::TOP_UP, WalletEntry::ADJUSTMENT, WalletEntry::DISPUTE],
        'spending' => [WalletEntry::CHARGE, WalletEntry::REFUND],
    ];

    public function __construct(
        protected TopUpService $topUps,
        protected DisputeService $disputes,
    ) {}

    public function index(Request $request, PricingService $pricing)
    {
        $user = $request->user();
        $filter = array_key_exists($request->query('show', ''), self::FILTERS) ? $request->query('show') : null;

        return Inertia::render('billing/index', [
            'balanceKobo' => $user->wallet_balance_kobo,
            'heldKobo' => $user->wallet_held_kobo,
            'prices' => $pricing->all(),
            'reminderKobo' => $user->low_balance_kobo,
            'filter' => $filter,
            'entries' => $this->history($user, $filter),
            'unfinished' => $this->topUpsOf($user)
                ->where('status', Transaction::STATUS_PENDING)
                ->latest('id')
                ->first(['reference', 'amount_kobo']),
        ]);
    }

    public function reminder(Request $request)
    {
        $data = $request->validate([
            'low_balance_kobo' => ['present', 'nullable', 'integer', 'min:10000', 'max:'.TopUpService::MAX_KOBO],
        ], ['low_balance_kobo.min' => 'Choose at least ₦100.']);

        $request->user()->update($data);

        return back()->with('success', $data['low_balance_kobo']
            ? 'We will email you when your balance goes under '.formatNaira($data['low_balance_kobo']).'.'
            : 'Reminder turned off.');
    }

    public function create(Request $request, PricingService $pricing)
    {
        if ($request->user()->wallet_frozen_at) {
            return redirect()->route('billing.index')->with('error', (new WalletFrozenException)->getMessage());
        }

        $amount = (int) $request->query('amount');

        return Inertia::render('billing/top-up', [
            'balanceKobo' => $request->user()->wallet_balance_kobo,
            'pricePerPage' => $pricing->all()['promotional'],
            'fee' => PaystackFee::rate(),
            'minimumKobo' => TopUpService::MIN_KOBO,
            'maximumKobo' => TopUpService::MAX_KOBO,
            'amountKobo' => $amount > 0 ? min(max($amount, TopUpService::MIN_KOBO), TopUpService::MAX_KOBO) : null,
            'returnTo' => $this->destination($request->user(), $request->query('return')) ? $request->query('return') : null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'amount_kobo' => ['required', 'integer', 'min:'.TopUpService::MIN_KOBO, 'max:'.TopUpService::MAX_KOBO],
            'return_to' => ['nullable', 'string'],
        ], [
            'amount_kobo.min' => 'The smallest top up is '.formatNaira(TopUpService::MIN_KOBO).'.',
            'amount_kobo.max' => 'The largest top up is '.formatNaira(TopUpService::MAX_KOBO).'.',
        ]);

        $returnTo = $validated['return_to'] ?? null;

        try {
            $result = $this->topUps->start(
                $request->user(),
                (int) $validated['amount_kobo'],
                $this->destination($request->user(), $returnTo) ? $returnTo : null,
            );

            // Redirect to Paystack checkout
            return Inertia::location($result['authorization_url']);
        } catch (WalletFrozenException $e) {
            return redirect()->route('billing.index')->with('error', $e->getMessage());
        } catch (\Exception $e) {
            logger()->error('Wallet top-up failed to start', ['error' => $e->getMessage(), 'user_id' => $request->user()->id]);

            return back()->with('error', 'We could not open the payment page. Please try again.');
        }
    }

    /**
     * One payment: waiting, received or failed. The page reloads this while
     * waiting, so the answer does not depend on Paystack's webhook.
     */
    public function show(Request $request, string $reference, PricingService $pricing)
    {
        $user = $request->user();
        $payment = $this->topUpsOf($user)->where('reference', $reference)->firstOrFail();
        $open = in_array($payment->status, [Transaction::STATUS_PENDING, Transaction::STATUS_ABANDONED], true);

        if ($open && Cache::add("top-up-check:{$payment->id}", true, 4)) {
            $payment = $this->topUps->refresh($payment);
        }

        $entry = WalletEntry::where('transaction_id', $payment->id)->first();
        $price = $pricing->all()['promotional'];

        return Inertia::render('billing/payment', [
            'payment' => [
                ...$payment->only(['reference', 'amount_kobo', 'fee_kobo', 'paid_with']),
                'total_kobo' => $payment->totalKobo(),
                'state' => match ($payment->status) {
                    Transaction::STATUS_COMPLETED => 'done',
                    Transaction::STATUS_FAILED => 'failed',
                    default => 'waiting',
                },
                'return_to' => $payment->return_to,
            ],
            'newBalanceKobo' => $entry?->balance_after_kobo,
            'messages' => $price ? intdiv($payment->amount_kobo, $price) : null,
            'next' => $this->destination($user, $payment->return_to),
        ]);
    }

    /** Paystack sends the customer back here. */
    public function paymentCallback(Request $request)
    {
        $payment = $this->topUpsOf($request->user())->where('reference', (string) $request->query('reference'))->first();

        return $payment
            ? redirect()->route('billing.top-up.show', $payment->reference)
            : redirect()->route('billing.index')->with('error', 'We could not find that payment. Please contact support if you were charged.');
    }

    /**
     * Webhook handler for Paystack
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();
        $event = $payload['event'] ?? null;

        logger()->info('Paystack webhook', ['event' => $event, 'reference' => $payload['data']['reference'] ?? null]);

        if (in_array($event, ['charge.dispute.create', 'charge.dispute.remind', 'charge.dispute.resolve'], true)) {
            // An error here answers 500, so Paystack sends it again.
            $this->disputes->handle($payload);

            return response()->json(['message' => 'Dispute received']);
        }

        // The only other event we act on
        if ($event === 'charge.success') {
            try {
                $result = $this->topUps->confirm($payload);

                return response()->json([
                    'success' => $result['success'],
                    'message' => $result['message'] ?? ($result['error'] ?? 'Processed'),
                ]);
            } catch (\Exception $e) {
                logger()->error('Webhook processing error', [
                    'error' => $e->getMessage(),
                    'reference' => $payload['data']['reference'] ?? null,
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'Processing error',
                ], 500);
            }
        }

        return response()->json(['message' => 'Event received']);
    }

    private function topUpsOf(User $user)
    {
        return Transaction::where('user_id', $user->id)->where('type', Transaction::TYPE_WALLET_TOP_UP);
    }

    /**
     * The page a payment was made for, if it is one of the user's own.
     *
     * @return array{label: string, url: string}|null
     */
    private function destination(User $user, mixed $returnTo): ?array
    {
        if ($returnTo === 'draft') {
            return ['label' => 'Back to my campaign', 'url' => route('campaigns.create.review')];
        }

        if (is_string($returnTo) && preg_match('/^campaign:(\d+)$/', $returnTo, $match) && $user->campaigns()->whereKey($match[1])->exists()) {
            return ['label' => 'Back to my campaign', 'url' => route('campaigns.show', $match[1])];
        }

        return null;
    }

    private function history(User $user, ?string $filter)
    {
        // A campaign's refunds arrive in many small pieces; show one a day.
        $page = $user->walletEntries()
            ->when($filter, fn ($q) => $q->whereIn('type', self::FILTERS[$filter]))
            ->selectRaw('MAX(id) as id, SUM(amount_kobo) as amount_kobo, SUM(message_count) as message_count')
            ->groupByRaw('CASE WHEN type = ? AND campaign_id IS NOT NULL THEN 0 ELSE id END, campaign_id, DATE(created_at), message_count IS NULL', [WalletEntry::REFUND])
            ->orderByRaw('MAX(id) DESC')
            ->paginate(20)
            ->withQueryString();

        $entries = WalletEntry::with(['campaign:id,name,route', 'transaction:id,reference,fee_kobo'])
            ->findMany($page->pluck('id'))
            ->keyBy('id');

        return $page->through(function ($group) use ($entries) {
            $entry = $entries[$group->id];

            return [
                'id' => $entry->id,
                'type' => $entry->type,
                'amount_kobo' => (int) $group->amount_kobo,
                'messages' => $group->message_count,
                'description' => $entry->description,
                'at' => $entry->created_at->toIso8601String(),
                'campaign' => $entry->campaign?->only(['id', 'name', 'route']),
                'payment' => $entry->transaction?->only(['reference', 'fee_kobo']),
            ];
        });
    }
}
