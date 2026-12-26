<?php

namespace Tests\Feature;

use App\Enums\SmsRoute;
use App\Models\AppSettings;
use App\Models\AppSettingsEnum;
use App\Models\SmsBatch;
use App\Models\SupplierCostAlert;
use App\Models\User;
use App\Services\Wallet\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierCostTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = app(PricingService::class);
        $this->pricing->setCost(SmsRoute::Promotional, 300);
        AppSettings::set(AppSettingsEnum::MARKUP_BASIS_POINTS, 2500);
        $this->admin = User::factory()->create(['is_admin' => true, 'two_factor_confirmed_at' => now()]);
        $this->travel(1)->minutes();
    }

    /** One accepted batch that the supplier billed at this rate. */
    private function sent(int $koboPerPage, array $attributes = []): void
    {
        $attributes += ['recipient_count' => 10, 'message_parts' => 2, 'route' => 'promotional', 'provider' => 'fake'];
        SmsBatch::create($attributes + [
            'user_id' => $this->admin->id, 'sender_id' => 'ACME', 'message' => 'x', 'status' => 'completed', 'submitted_at' => now(),
            'provider_cost_kobo' => $koboPerPage * $attributes['recipient_count'] * $attributes['message_parts'],
        ]);
    }

    private function check(): ?SupplierCostAlert
    {
        $this->artisan('sms:check-supplier-costs')->assertSuccessful();

        return SupplierCostAlert::open()->first();
    }

    public function test_price_is_cost_plus_markup_rounded_up_to_a_kobo(): void
    {
        $this->assertSame(375, $this->pricing->pricePerPage(SmsRoute::Promotional));
        $this->assertNull($this->pricing->pricePerPage(SmsRoute::Corporate));
        $this->assertSame(300, PricingService::price(300, 0));
        $this->assertSame(404, PricingService::price(333, 2125)); // 403.7625
        $this->assertSame(110, PricingService::price(100, 1000));
    }

    public function test_matching_costs_raise_nothing(): void
    {
        $this->assertNull($this->check());
        $this->sent(300);
        $this->assertNull($this->check());
    }

    public function test_a_change_is_reported_once_and_never_applied_by_itself(): void
    {
        $this->sent(350);

        $this->assertSame([300, 350], array_values($this->check()->only(['expected_kobo', 'observed_kobo'])));
        $this->check();
        $this->assertSame(1, SupplierCostAlert::count());
        $this->assertSame(375, $this->pricing->pricePerPage(SmsRoute::Promotional));

        $this->actingAs($this->admin)->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('supplierCostAlerts', 1));
        $this->get(route('admin.pricing.index'))->assertInertia(fn ($page) => $page->where('alerts.0.new_price_kobo', 438));
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('supplierCostAlerts', 0));
    }

    public function test_one_odd_charge_and_other_providers_are_ignored(): void
    {
        foreach ([300, 300, 900] as $rate) {
            $this->sent($rate);
        }
        $this->sent(999, ['provider' => 'smslive247']);

        $this->assertNull($this->check());
    }

    public function test_admin_confirms_in_one_step(): void
    {
        $this->sent(350);
        $alert = $this->check();
        $url = route('admin.pricing.confirm-cost', $alert);

        $this->actingAs(User::factory()->create())->post($url, ['observed_kobo' => 350])->assertUnauthorized();
        $this->actingAs($this->admin)->post($url, ['observed_kobo' => 340])->assertSessionHas('error');
        $this->assertSame(300, $this->pricing->costPerPage(SmsRoute::Promotional));

        $this->travel(1)->minutes();
        $this->post($url, ['observed_kobo' => 350])->assertSessionHas('success');
        $this->assertSame(438, $this->pricing->pricePerPage(SmsRoute::Promotional));
        $this->assertNull($this->check());
        $this->post($url, ['observed_kobo' => 350])->assertSessionHas('error');
    }

    public function test_dismissed_difference_stays_quiet_until_it_changes(): void
    {
        $this->sent(350);
        $this->actingAs($this->admin)->post(route('admin.pricing.dismiss-cost', $this->check()))->assertSessionHas('success');

        $this->assertNull($this->check());
        $this->assertSame(300, $this->pricing->costPerPage(SmsRoute::Promotional));

        foreach (range(1, 5) as $i) {
            $this->sent(400);
        }
        $this->assertSame(400, $this->check()->observed_kobo);
    }

    public function test_an_alert_closes_when_the_cost_returns_or_is_edited(): void
    {
        $this->sent(350);
        $this->check();
        foreach (range(1, 5) as $i) {
            $this->sent(300);
        }
        $this->assertNull($this->check());

        foreach (range(1, 5) as $i) {
            $this->sent(350);
        }
        $this->assertNotNull($this->check());
        $this->travel(1)->minutes();
        $this->actingAs($this->admin)->post(route('admin.pricing.update'), [
            'promotional_cost_kobo' => 360, 'corporate_cost_kobo' => 500, 'markup_basis_points' => 0,
        ])->assertSessionHasNoErrors();
        // Older sends say nothing about a cost entered after them.
        $this->assertNull($this->check());
    }
}
