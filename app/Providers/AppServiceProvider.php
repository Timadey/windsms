<?php

namespace App\Providers;

use App\Services\Admin\OperationsAlerts;
use App\Services\Admin\Signals;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        require_once app_path('Contracts/Helpers.php');

        // The AI is paid for by us, not from the customer's wallet.
        RateLimiter::for('mixer', fn (Request $request) => [
            Limit::perMinute(10)->by('mixer:minute:'.$request->user()->id),
            Limit::perDay(100)->by('mixer:day:'.$request->user()->id),
        ]);

        // Fires every few seconds in the queue worker, busy or not.
        Event::listen(Looping::class, function (Looping $event) {
            // The one that also handles 'default' does the main work.
            Signals::beat(str_contains($event->queue, 'default') ? Signals::WORKER : Signals::API_WORKER);

            if (Cache::add('operations:worker-check', true, 300)) {
                rescue(fn () => app(OperationsAlerts::class)->checkScheduler());
            }
        });

        // Fetch the other screens' code once the first has loaded, so opening
        // one only waits for its data.
        Vite::prefetch(concurrency: 3);
    }
}
