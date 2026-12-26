<?php

namespace App\Console\Commands;

use App\Enums\SmsRoute;
use App\Services\Wallet\SupplierCostMonitor;
use Illuminate\Console\Command;

class CheckSupplierCosts extends Command
{
    protected $signature = 'sms:check-supplier-costs';

    protected $description = 'Alert the admin when a supplier charges something other than the cost entered';

    public function handle(SupplierCostMonitor $monitor): int
    {
        foreach (SmsRoute::cases() as $route) {
            try {
                $alert = $monitor->check($route);
            } catch (\InvalidArgumentException $e) {
                $this->warn("{$route->value}: {$e->getMessage()}");

                continue;
            }

            $this->line($route->value.': '.($alert
                ? "{$alert->provider} charges ".formatNaira($alert->observed_kobo).', entered as '.formatNaira($alert->expected_kobo)
                : 'no difference found'));
        }

        return self::SUCCESS;
    }
}
