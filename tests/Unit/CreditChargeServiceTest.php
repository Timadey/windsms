<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\CreditChargeService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditChargeServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(float $pricePerPart = 5.0, float $markupPercent = 0.0): CreditChargeService
    {
        $settings = app(SettingsService::class);
        $settings->set(CreditChargeService::SETTING_PRICE_PER_PART, $pricePerPart);
        $settings->set(CreditChargeService::SETTING_MARKUP_PERCENT, $markupPercent);

        return new CreditChargeService($settings);
    }

    public function test_estimate_charge_is_parts_times_price_per_part(): void
    {
        $service = $this->service(pricePerPart: 5.0);

        $this->assertEquals(5.0, $service->estimateCharge(1));
        $this->assertEquals(10.0, $service->estimateCharge(2));
        $this->assertEquals(25.0, $service->estimateCharge(5));
    }

    public function test_estimate_total_scales_with_recipient_count(): void
    {
        $service = $this->service(pricePerPart: 5.0);

        $this->assertEquals(50.0, $service->estimateTotal(10, 'Hello there'));
    }

    public function test_compute_charge_applies_markup_on_provider_charge(): void
    {
        $service = $this->service(pricePerPart: 5.0, markupPercent: 10.0);

        $result = $service->computeCharge(3.4, 1);

        $this->assertEquals(3.74, $result['credits_charged']);
        $this->assertEquals(3.4, $result['provider_charge']);
    }

    public function test_compute_charge_uses_provider_charge_even_when_above_estimate(): void
    {
        $service = $this->service(pricePerPart: 5.0);

        // Provider reports a charge higher than the admin rate fallback
        $result = $service->computeCharge(8.0, 1);

        $this->assertEquals(8.0, $result['credits_charged']);
    }

    public function test_compute_charge_falls_back_to_admin_rate_when_provider_reports_none(): void
    {
        $service = $this->service(pricePerPart: 5.0);

        $result = $service->computeCharge(null, 2);

        $this->assertEquals(10.0, $result['credits_charged']);
        $this->assertNull($result['provider_charge']);
    }

    public function test_compute_charge_ignores_zero_provider_charge(): void
    {
        $service = $this->service(pricePerPart: 5.0);

        $result = $service->computeCharge(0.0, 3);

        $this->assertEquals(15.0, $result['credits_charged']);
        $this->assertNull($result['provider_charge']);
    }

    public function test_can_send_checks_wallet_against_estimate(): void
    {
        $service = $this->service(pricePerPart: 5.0);
        $user = User::factory()->create(['credit_balance' => 15.0]);

        $this->assertTrue($service->canSend($user, 3));
        $this->assertFalse($service->canSend($user, 4));

        $this->assertTrue($service->canSendTotal($user, 3, 'Hello'));
        $this->assertFalse($service->canSendTotal($user, 4, 'Hello'));
    }
}
