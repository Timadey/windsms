<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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

        // Links in emails, such as password resets, must not follow whatever
        // address the request claims to be for.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
        }

        // The AI is paid for by us, not from the customer's wallet.
        RateLimiter::for('mixer', fn (Request $request) => [
            Limit::perMinute(10)->by('mixer:minute:'.$request->user()->id),
            Limit::perDay(100)->by('mixer:day:'.$request->user()->id),
        ]);

        // Fetch the other screens' code once the first has loaded, so opening
        // one only waits for its data.
        Vite::prefetch(concurrency: 3);
    }
}
