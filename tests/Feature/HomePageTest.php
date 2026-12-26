<?php

namespace Tests\Feature;

use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_the_prices_customers_pay(): void
    {
        AppSettings::set(AppSettingsEnum::SUPPLIER_COST_PROMOTIONAL, 700);

        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
            ->component('welcome')
            ->where('canRegister', true)
            ->where('prices', $this->app->make(\App\Services\Wallet\PricingService::class)->all())
            ->where('prices.promotional', fn ($kobo) => $kobo >= 700));
    }

    public function test_the_pages_it_links_to_open(): void
    {
        foreach (['pricing', 'contact', 'terms', 'privacy', 'login', 'register'] as $page) {
            $this->get(route($page))->assertOk();
        }
    }
}
