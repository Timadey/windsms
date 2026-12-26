<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SmsRoute;
use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\SupplierCostAlert;
use App\Services\Wallet\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PricingController extends Controller
{
    public function index(PricingService $pricing)
    {
        return Inertia::render('admin/pricing/index', [
            'costs' => $pricing->costs(),
            'prices' => $pricing->all(),
            'markupBasisPoints' => $pricing->markupBasisPoints(),
            'alerts' => SupplierCostAlert::open()->get()->map(fn (SupplierCostAlert $alert) => [
                ...$alert->only(['id', 'route', 'provider', 'expected_kobo', 'observed_kobo']),
                'new_price_kobo' => PricingService::price($alert->observed_kobo, $pricing->markupBasisPoints()),
            ]),
            'margins' => $this->margins(),
        ]);
    }

    public function update(Request $request, PricingService $pricing)
    {
        $validated = $request->validate([
            'promotional_cost_kobo' => 'required|integer|min:1|max:1000000',
            'corporate_cost_kobo' => 'required|integer|min:1|max:1000000',
            'markup_basis_points' => 'required|integer|min:0|max:100000',
        ]);

        DB::transaction(function () use ($pricing, $validated) {
            AppSettings::set(AppSettingsEnum::MARKUP_BASIS_POINTS, (int) $validated['markup_basis_points']);

            foreach (SmsRoute::cases() as $route) {
                $cost = (int) $validated["{$route->value}_cost_kobo"];

                if ($cost !== $pricing->costPerPage($route)) {
                    $pricing->setCost($route, $cost);
                    SupplierCostAlert::open()->where('route', $route)->update(['status' => SupplierCostAlert::RESOLVED]);
                }
            }
        });

        return redirect()->back()->with('success', 'Prices updated. They apply to campaigns that start from now on.');
    }

    /**
     * Accept what the supplier now charges as the route's cost.
     */
    public function confirmCost(Request $request, SupplierCostAlert $alert, PricingService $pricing)
    {
        $shown = (int) $request->validate(['observed_kobo' => 'required|integer'])['observed_kobo'];

        $confirmed = DB::transaction(function () use ($alert, $shown, $pricing) {
            // The figure may have moved, or been dealt with, since the page loaded.
            $claimed = SupplierCostAlert::open()->whereKey($alert->id)->where('observed_kobo', $shown)
                ->update(['status' => SupplierCostAlert::CONFIRMED]) === 1;

            if ($claimed) {
                $pricing->setCost($alert->route, $shown);
            }

            return $claimed;
        });

        return $confirmed
            ? redirect()->back()->with('success', 'Cost updated. The new price applies to campaigns that start from now on.')
            : redirect()->back()->with('error', 'This has changed since you opened the page. Please check the new figures.');
    }

    /**
     * Keep the current cost. The same difference is not reported again.
     */
    public function dismissCost(SupplierCostAlert $alert)
    {
        SupplierCostAlert::open()->whereKey($alert->id)->update(['status' => SupplierCostAlert::DISMISSED]);

        return redirect()->back()->with('success', 'Cost left as it is.');
    }

    /**
     * What users paid against what suppliers charged, over the last 30 days.
     * Only batches whose supplier cost is known are compared.
     */
    private function margins(): array
    {
        $batches = DB::table('sms_batches')
            ->where('submitted_at', '>=', now()->subDays(30))
            ->where('is_test', false)
            ->whereNotNull('provider_cost_kobo');

        $costs = (clone $batches)->groupBy('route', 'provider')
            ->select('route', 'provider', DB::raw('SUM(provider_cost_kobo) as cost'))->get();

        $revenue = DB::table('campaign_logs')
            ->joinSub($batches->select('id', 'route', 'provider'), 'batches', 'batches.id', '=', 'campaign_logs.sms_batch_id')
            ->whereIn('billing_status', ['held', 'charged'])
            ->groupBy('batches.route', 'batches.provider')
            ->select('batches.route', 'batches.provider', DB::raw('SUM(message_parts) as pages'), DB::raw('SUM(price_kobo) as revenue'))
            ->get()
            ->keyBy(fn ($row) => "{$row->route}|{$row->provider}");

        return $costs->map(function ($row) use ($revenue) {
            $match = $revenue->get("{$row->route}|{$row->provider}");

            return [
                'route' => $row->route,
                'provider' => $row->provider,
                'pages' => (int) ($match->pages ?? 0),
                'revenue_kobo' => (int) ($match->revenue ?? 0),
                'cost_kobo' => (int) $row->cost,
            ];
        })->all();
    }
}
