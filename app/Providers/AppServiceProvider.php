<?php

namespace App\Providers;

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

        // Fetch the other screens' code once the first has loaded, so opening
        // one only waits for its data.
        Vite::prefetch(concurrency: 3);
    }
}
