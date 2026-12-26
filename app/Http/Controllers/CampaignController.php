<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientBalanceException;
use App\Http\Requests\StoreCampaignRequest;
use App\Models\Campaign;
use App\Models\SenderId;
use App\Services\CampaignReportService;
use App\Services\CampaignService;
use App\Services\Wallet\CampaignQuoteService;
use App\Support\Search;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CampaignController extends Controller
{
    public function __construct(
        protected CampaignService $campaignService
    ) {}

    public function index(Request $request)
    {
        $filter = in_array($request->query('show'), ['sending', 'scheduled', 'done'], true) ? $request->query('show') : null;
        $search = $request->string('search')->trim()->substr(0, 100)->value();

        return Inertia::render('Campaigns/Index', [
            'campaigns' => $request->user()->campaigns()
                ->withTracking()
                ->when($filter, fn ($q) => $q->inStage($filter))
                ->when($search !== '', fn ($q) => Search::contains($q, 'name', $search))
                ->latest('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Campaign $campaign) => $campaign->toRow()),
            'filter' => $filter,
            'search' => $search,
        ]);
    }

    public function store(StoreCampaignRequest $request)
    {
        try {
            $campaign = $this->campaignService->createCampaign($request->validated(), $request->user(), $request->draft);
        } catch (InsufficientBalanceException $e) {
            return back()->withErrors(['balance' => $e->getMessage()]);
        } catch (\Exception $e) {
            return back()->with('error', $this->reason($e));
        }

        // Null when a second tap arrives after the first one has sent it.
        return $campaign
            ? redirect()->route('campaigns.sent', $campaign)
            : redirect()->route('campaigns.index');
    }

    public function sent(Request $request, Campaign $campaign)
    {
        abort_unless($campaign->user_id === $request->user()->id, 403);

        return Inertia::render('Campaigns/Sent', [
            'campaign' => $campaign->only(['id', 'route', 'total_recipients', 'held_kobo', 'recurrence_type']) + [
                'scheduled' => $campaign->status === 'scheduled',
                'dispatch_at' => $campaign->dispatch_at?->toIso8601String(),
                'versions' => count($campaign->versions ?? []),
            ],
        ]);
    }

    public function show(Request $request, Campaign $campaign, CampaignQuoteService $quotes, CampaignReportService $reports)
    {
        abort_unless($campaign->user_id === $request->user()->id, 403);

        $campaign = $campaign->newQuery()->withTracking()->find($campaign->id);

        return Inertia::render('Campaigns/Show', [
            'campaign' => $campaign->only(['id', 'name', 'message', 'status', 'route', 'total_recipients', 'recurrence_type']) + [
                // What it went out as, or would now.
                'sender_id' => $campaign->sender_id ?? $campaign->smsBatches()->value('sender_id') ?? SenderId::shared() ?? 'No sender ID yet',
                'stage' => $campaign->stage(),
                'at' => ($campaign->dispatch_at ?? $campaign->created_at)->toIso8601String(),
            ],
            'summary' => $reports->summary($campaign),
            // Nothing held yet on a paused campaign means it never started.
            'unpaid' => $campaign->status === 'paused' && $campaign->held_kobo === null
                ? $this->unpaid($campaign, $quotes)
                : null,
            // Whether the page should keep itself up to date.
            'live' => $campaign->status === 'processing' || $campaign->is_tracking,
        ]);
    }

    /** Every number in the campaign, with what became of it. */
    public function report(Request $request, Campaign $campaign, CampaignReportService $reports)
    {
        abort_unless($campaign->user_id === $request->user()->id, 403);

        $tab = in_array($request->query('tab'), CampaignReportService::TABS, true) ? $request->query('tab') : 'delivered';

        return Inertia::render('Campaigns/Report', [
            'campaign' => $campaign->only(['id', 'name']),
            'tab' => $tab,
            'summary' => $reports->summary($campaign),
            'numbers' => $reports->numbers($campaign, $tab),
            'resend' => $tab === 'failed' ? $reports->resend($campaign) : null,
            'balanceKobo' => $request->user()->wallet_balance_kobo,
        ]);
    }

    public function resend(Request $request, Campaign $campaign, CampaignReportService $reports)
    {
        abort_unless($campaign->user_id === $request->user()->id, 403);
        $request->validate(['quoted_kobo' => ['nullable', 'integer']]);

        try {
            $resend = $reports->resendOnCorporate($campaign, $request->integer('quoted_kobo') ?: null);
        } catch (\Exception $e) {
            return back()->with('error', $this->reason($e));
        }

        return $resend ? redirect()->route('campaigns.sent', $resend) : back();
    }

    private function unpaid(Campaign $campaign, CampaignQuoteService $quotes): ?array
    {
        try {
            $total = $quotes->quoteCampaign($campaign)['total_kobo'];
        } catch (\Exception) {
            return null; // No price set for the route.
        }

        $balance = $campaign->user->wallet_balance_kobo;

        return ['total_kobo' => $total, 'balance_kobo' => $balance, 'shortfall_kobo' => max(0, $total - $balance)];
    }

    public function restart(Campaign $campaign)
    {
        if ($campaign->user_id !== auth()->id()) {
            abort(403);
        }

        try {
            $message = $this->campaignService->restartCampaign($campaign);

            return redirect()->back()->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $this->reason($e));
        }
    }
}
