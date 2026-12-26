<?php

namespace App\Http\Controllers;

use App\Enums\SmsRoute;
use App\Services\DashboardService;
use App\Services\Wallet\PricingService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    public function index(Request $request, PricingService $pricing)
    {
        $user = $request->user();

        return Inertia::render('dashboard', [
            'balanceKobo' => $user->wallet_balance_kobo,
            'pricePerPage' => $pricing->pricePerPage(SmsRoute::Promotional),
            'month' => $this->dashboardService->thisMonth($user),
            'setup' => $this->dashboardService->setup($user),
            'campaigns' => $this->dashboardService->recentCampaigns($user),
        ]);
    }
}
