<?php

namespace App\Services\Wallet;

use App\Enums\SmsRoute;
use App\Exceptions\RefusedException;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use Illuminate\Support\Carbon;

/**
 * Users pay the supplier's cost per page plus the markup, rounded up to a
 * whole kobo.
 */
class PricingService
{
    public function costPerPage(SmsRoute $route): ?int
    {
        return AppSettings::get(self::costSetting($route)) ?: null;
    }

    /** Hundredths of a percent, so 25.5% is 2550. */
    public function markupBasisPoints(): int
    {
        return AppSettings::get(AppSettingsEnum::MARKUP_BASIS_POINTS);
    }

    /**
     * Price of one SMS page in kobo, or null while the admin has not entered
     * the route's cost.
     */
    public function pricePerPage(SmsRoute $route): ?int
    {
        $cost = $this->costPerPage($route);

        return $cost === null ? null : self::price($cost, $this->markupBasisPoints());
    }

    public static function price(int $costKobo, int $markupBasisPoints): int
    {
        return intdiv($costKobo * (10_000 + $markupBasisPoints) + 9_999, 10_000);
    }

    /**
     * @throws RefusedException so that nothing is ever sent for free by accident
     */
    public function requirePricePerPage(SmsRoute $route): int
    {
        return $this->pricePerPage($route)
            ?? throw new RefusedException('route_not_priced', "Sending on the {$route->value} route is not available yet: no price has been set.", 'route');
    }

    /** @return array<string, int|null> */
    public function all(): array
    {
        return $this->perRoute($this->pricePerPage(...));
    }

    /** @return array<string, int|null> */
    public function costs(): array
    {
        return $this->perRoute($this->costPerPage(...));
    }

    public function setCost(SmsRoute $route, int $kobo): void
    {
        if ($kobo === $this->costPerPage($route)) {
            return;
        }

        AppSettings::set(self::costSetting($route), $kobo);
        AppSettings::set(self::costSetAtSetting($route), now()->getTimestamp());
    }

    /** Supplier charges from before this say nothing about the current cost. */
    public function costSetAt(SmsRoute $route): Carbon
    {
        return Carbon::createFromTimestamp(AppSettings::get(self::costSetAtSetting($route)), config('app.timezone'));
    }

    private function perRoute(callable $value): array
    {
        return collect(SmsRoute::cases())->mapWithKeys(fn (SmsRoute $route) => [$route->value => $value($route)])->all();
    }

    private static function costSetting(SmsRoute $route): AppSettingsEnum
    {
        return match ($route) {
            SmsRoute::Promotional => AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL,
            SmsRoute::Corporate => AppSettingsEnum::SUPPLIER_COST_CORPORATE,
        };
    }

    private static function costSetAtSetting(SmsRoute $route): AppSettingsEnum
    {
        return match ($route) {
            SmsRoute::Promotional => AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL_SET_AT,
            SmsRoute::Corporate => AppSettingsEnum::SUPPLIER_COST_CORPORATE_SET_AT,
        };
    }
}
