<?php

namespace App\Console\Commands;

use App\Services\Admin\HealthService;
use App\Services\Admin\OperationsAlerts;
use App\Services\Admin\Signals;
use Illuminate\Console\Command;

class CheckOperations extends Command
{
    protected $signature = 'operations:check';

    protected $description = 'Check supplier balances and email the team about urgent problems';

    public function handle(HealthService $health, OperationsAlerts $alerts): int
    {
        Signals::beat(Signals::SCHEDULER);

        $health->refreshBalances();
        $alerts->checkEverything();

        return self::SUCCESS;
    }
}
