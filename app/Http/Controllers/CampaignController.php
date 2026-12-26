<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientBalanceException;
use App\Http\Requests\StoreCampaignRequest;
use App\Models\Campaign;
use App\Services\CampaignService;
use App\Services\Wallet\CampaignQuoteService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CampaignController extends Controller
{
    public function __construct(
        protected CampaignService $campaignService
    ) {}

    public function index(Request $request)
    {
        $campaigns = Campaign::where('user_id', $request->user()->id)
            ->withCount('logs')
            ->latest()
            ->paginate(10);

        return Inertia::render('Campaigns/Index', [
            'campaigns' => $campaigns,
        ]);
    }

    public function store(StoreCampaignRequest $request)
    {
        try {
            $campaign = $this->campaignService->createCampaign($request->validated(), $request->user(), $request->draft);
        } catch (InsufficientBalanceException $e) {
            return back()->withErrors(['balance' => $e->getMessage()]);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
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

    public function show(Campaign $campaign, CampaignQuoteService $quotes)
    {
        if ($campaign->user_id !== auth()->id()) {
            abort(403);
        }

        $logs = $campaign->logs()->with('subscriber')->paginate(10);
        $campaign->setRelation('logs', $logs);

        $batches = $campaign->smsBatches()->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status IN ('submitted', 'completed') THEN 1 ELSE 0 END) as accepted")
            ->selectRaw("SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as tracking")
            ->first();

        return Inertia::render('Campaigns/Show', [
            'campaign' => $campaign,
            // Nothing held yet on a paused campaign means it never started.
            'unpaid' => $campaign->status === 'paused' && $campaign->held_kobo === null
                ? $this->unpaid($campaign, $quotes)
                : null,
            'progress' => [
                'batches' => (int) $batches->total,
                'batches_accepted' => (int) $batches->accepted,
                // Whether the page should keep itself up to date.
                'live' => $campaign->status === 'processing' || $batches->tracking > 0,
            ],
        ]);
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
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
