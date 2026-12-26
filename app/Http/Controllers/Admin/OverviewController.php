<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\HealthService;
use App\Services\Admin\OverviewService;
use App\Services\Admin\Signals;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OverviewController extends Controller
{
    public function __invoke(Request $request, HealthService $health, OverviewService $overview)
    {
        $period = $request->query('period');
        $period = is_string($period) && isset(OverviewService::PERIODS[$period]) ? $period : '7';

        return Inertia::render('admin/overview', [
            'period' => $period,
            'issues' => $health->issues(),
            'balances' => collect(Signals::balances())->map(fn ($row, $provider) => [
                'supplier' => HealthService::supplierName($provider),
                'balance' => $row['balance'],
                'at' => now()->setTimestamp($row['at'])->toIso8601String(),
            ])->values(),
            'quiet' => $overview->quiet(),
            ...$overview->figures($period),
        ]);
    }
}
