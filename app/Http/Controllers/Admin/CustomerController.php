<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\ApiRequest;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\SmsBatch;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WalletEntry;
use App\Services\Wallet\SmsBillingService;
use App\Support\Search;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * For answering a customer's question. Shows what happened, never the people
 * in their contacts or the text they sent.
 */
class CustomerController extends Controller
{
    private const FILTERS = ['all', 'sending', 'never', 'frozen'];

    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'all';
        $lastSent = SmsBatch::select('submitted_at')->whereColumn('user_id', 'users.id')->whereNotNull('submitted_at')->latest('submitted_at')->limit(1);

        $customers = User::query()
            ->select(['id', 'name', 'email', 'business_name', 'wallet_balance_kobo', 'wallet_frozen_at', 'is_admin', 'created_at'])
            ->selectSub($lastSent, 'last_sent_at')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                foreach (['name', 'email', 'business_name', 'phone'] as $column) {
                    Search::contains($query, $column, $search, 'or');
                }
            }))
            ->when($filter === 'frozen', fn ($query) => $query->whereNotNull('wallet_frozen_at'))
            ->when($filter === 'sending', fn ($query) => $query->whereExists($this->sentSince(now()->subDays(30))))
            ->when($filter === 'never', fn ($query) => $query->whereNotExists($this->sentSince(null)))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => [
                ...$user->only(['id', 'name', 'email', 'business_name', 'wallet_balance_kobo', 'is_admin']),
                'frozen' => $user->wallet_frozen_at !== null,
                'joined_at' => $user->created_at->toIso8601String(),
                'last_sent_at' => $user->last_sent_at ? now()->parse($user->last_sent_at)->toIso8601String() : null,
            ]);

        return Inertia::render('admin/customers/index', compact('customers', 'search', 'filter'));
    }

    public function show(Request $request, User $user)
    {
        $messages = CampaignLog::where('user_id', $user->id)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN delivery_status = 'delivered' THEN 1 ELSE 0 END) as delivered")
            ->selectRaw("SUM(CASE WHEN status = 'failed' OR delivery_status = 'undelivered' THEN 1 ELSE 0 END) as failed")
            ->selectRaw('SUM(CASE WHEN billing_status IN (?, ?) THEN price_kobo ELSE 0 END) as spent', [SmsBillingService::HELD, SmsBillingService::CHARGED])
            ->selectRaw('SUM(CASE WHEN billing_status = ? THEN price_kobo ELSE 0 END) as refunded', [SmsBillingService::REFUNDED])
            ->first();

        return Inertia::render('admin/customers/show', [
            'customer' => [
                ...$user->only(['id', 'name', 'email', 'business_name', 'phone', 'wallet_balance_kobo', 'wallet_held_kobo', 'is_admin']),
                'joined_at' => $user->created_at->toIso8601String(),
                'verified' => $user->email_verified_at !== null,
                'two_factor' => $user->two_factor_confirmed_at !== null,
                'frozen_at' => $user->wallet_frozen_at?->toIso8601String(),
                'contacts' => $user->subscribers()->count(),
                'disputes' => $user->paymentDisputes()->count(),
            ],
            'totals' => [
                'topped_up_kobo' => (int) $user->walletEntries()->where('type', WalletEntry::TOP_UP)->sum('amount_kobo'),
                'spent_kobo' => (int) $messages->spent,
                'refunded_kobo' => (int) $messages->refunded,
                'messages' => (int) $messages->total,
                'delivered' => (int) $messages->delivered,
                'failed' => (int) $messages->failed,
            ],
            // What this admin may do to the balance, or null for their own.
            'balanceChange' => $user->is($request->user()) ? null : ['max_kobo' => config('wallet.admin_change.max_kobo')],
            'api' => [
                'enabled' => $user->api_disabled_at === null,
                'limit_lifted' => $user->api_limit_lifted_at !== null,
                'requests_today' => ApiRequest::where('user_id', $user->id)->where('created_at', '>=', today())->count(),
                'keys' => $user->apiKeys()->active()->latest('id')->get()->map(fn (ApiKey $key) => [
                    ...$key->only(['id', 'name', 'mode']),
                    'label' => $key->label(),
                    'last_used_at' => $key->last_used_at?->toIso8601String(),
                ]),
            ],
            'senderIds' => $user->senderIds()->latest('id')->get()->map(fn ($sender) => [
                ...$sender->only(['id', 'sender_id', 'status']), 'corporate' => $sender->corporate_approved_at !== null,
            ]),
            'campaigns' => $user->campaigns()->withTracking()->latest('id')->limit(10)->get()->map(fn (Campaign $campaign) => [
                ...$campaign->only(['id', 'name', 'route', 'total_recipients', 'delivered_count', 'cost_kobo']),
                'stage' => $campaign->stage(),
                'failed_count' => $campaign->failed_count + $campaign->undelivered_count,
                'at' => ($campaign->dispatch_at ?? $campaign->created_at)->toIso8601String(),
            ]),
            'payments' => Transaction::where('user_id', $user->id)->latest('id')->limit(10)->get()->map(fn (Transaction $payment) => [
                ...$payment->only(['id', 'reference', 'status', 'amount_kobo', 'fee_kobo', 'paid_with']),
                'at' => $payment->created_at->toIso8601String(),
            ]),
            'wallet' => $user->walletEntries()->latest('id')->limit(15)->get()->map(fn (WalletEntry $entry) => [
                // Single messages name the number they went to.
                ...$entry->only(['id', 'type', 'amount_kobo', 'balance_after_kobo']),
                'description' => preg_replace('/\+?\d{7,9}(?=\d{4}\b)/', '•••', (string) $entry->description),
                'at' => $entry->created_at->toIso8601String(),
            ]),
        ]);
    }

    private function sentSince(?\DateTimeInterface $since): callable
    {
        return fn ($query) => $query->from('sms_batches')->whereColumn('sms_batches.user_id', 'users.id')->where('sms_batches.is_test', false)
            ->when($since, fn ($query) => $query->where('submitted_at', '>=', $since), fn ($query) => $query->whereNotNull('submitted_at'));
    }
}
