<?php

namespace App\Services\Wallet;

use App\Enums\SmsRoute;
use App\Models\SmsBatch;
use App\Models\SupplierCostAlert;
use App\Notifications\SupplierCostChanged;
use App\Notifications\TeamEmail;
use App\Services\Sms\SmsService;

/**
 * Compares what suppliers really charge with the cost the admin entered.
 *
 * It only raises alerts. Costs, and so prices, change when an admin says so.
 */
class SupplierCostMonitor
{
    /** Batches looked at. The middle value is used, so one odd charge is ignored. */
    private const SAMPLE = 5;

    public function __construct(private PricingService $pricing, private SmsService $sms) {}

    public function check(SmsRoute $route): ?SupplierCostAlert
    {
        $expected = $this->pricing->costPerPage($route);
        $provider = $this->sms->resolveProvider($route)->name();
        $observed = $expected === null ? null : $this->observedCost($route, $provider);

        $open = SupplierCostAlert::open()->where('route', $route)->latest('id')->first();

        if ($open && ($open->provider !== $provider || $expected === null || $observed === $expected)) {
            $open->update(['status' => SupplierCostAlert::RESOLVED]);
            $open = null;
        }

        if ($observed === null || $observed === $expected || $this->wasDismissed($route, $provider, $expected, $observed)) {
            return $open;
        }

        $values = ['expected_kobo' => $expected, 'observed_kobo' => $observed];

        if ($open) {
            $open->update($values);

            if ($open->wasChanged('observed_kobo')) {
                TeamEmail::toTeam(new SupplierCostChanged($open));
            }

            return $open;
        }

        $alert = SupplierCostAlert::create($values + ['route' => $route, 'provider' => $provider]);
        TeamEmail::toTeam(new SupplierCostChanged($alert));

        return $alert;
    }

    /**
     * Kobo per page over the latest sends since the cost was last entered.
     */
    private function observedCost(SmsRoute $route, string $provider): ?int
    {
        $rates = SmsBatch::query()
            ->where('route', $route)
            ->where('provider', $provider)
            ->where('provider_cost_kobo', '>', 0)
            ->where('submitted_at', '>=', $this->pricing->costSetAt($route))
            ->latest('id')
            ->take(self::SAMPLE)
            ->get(['id', 'provider_cost_kobo', 'recipient_count', 'message_parts'])
            ->map(fn (SmsBatch $batch) => (int) ceil($batch->provider_cost_kobo / max(1, $batch->recipient_count * $batch->message_parts)))
            ->sort()
            ->values();

        return $rates->isEmpty() ? null : $rates[intdiv($rates->count(), 2)];
    }

    private function wasDismissed(SmsRoute $route, string $provider, int $expected, int $observed): bool
    {
        return SupplierCostAlert::where(['route' => $route, 'provider' => $provider])
            ->where('status', SupplierCostAlert::DISMISSED)
            ->where(['expected_kobo' => $expected, 'observed_kobo' => $observed])
            ->exists();
    }
}
