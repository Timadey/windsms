<?php

namespace Tests\Unit;

use App\Models\CreditBand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditBandTest extends TestCase
{
    use RefreshDatabase;

    public function test_find_band_for_units_returns_null_below_lowest_minimum(): void
    {
        CreditBand::factory()->create(['min_units' => 100, 'price_per_unit' => 5.00]);
        CreditBand::factory()->create(['min_units' => 500, 'price_per_unit' => 4.50]);

        $this->assertNull(CreditBand::findBandForUnits(50));
        $this->assertNull(CreditBand::findBandForUnits(99));
    }

    public function test_find_band_for_units_returns_matching_band_within_range(): void
    {
        $first = CreditBand::factory()->create(['min_units' => 100, 'price_per_unit' => 5.00]);
        $second = CreditBand::factory()->create(['min_units' => 500, 'price_per_unit' => 4.50]);

        // Units between 100 and 499 use the first band
        $this->assertEquals($first->id, CreditBand::findBandForUnits(100)->id);
        $this->assertEquals($first->id, CreditBand::findBandForUnits(250)->id);
        $this->assertEquals($first->id, CreditBand::findBandForUnits(499)->id);

        // Exactly 500 and above use the second band
        $this->assertEquals($second->id, CreditBand::findBandForUnits(500)->id);
    }

    public function test_find_band_for_units_top_band_extends_upward(): void
    {
        $second = CreditBand::factory()->create(['min_units' => 500, 'price_per_unit' => 4.50]);

        $this->assertEquals($second->id, CreditBand::findBandForUnits(500)->id);
        $this->assertEquals($second->id, CreditBand::findBandForUnits(10000)->id);
        $this->assertEquals($second->id, CreditBand::findBandForUnits(PHP_INT_MAX)->id);
    }

    public function test_find_band_for_units_ignores_inactive_bands(): void
    {
        CreditBand::factory()->create(['min_units' => 100, 'price_per_unit' => 5.00, 'is_active' => false]);
        $active = CreditBand::factory()->create(['min_units' => 200, 'price_per_unit' => 4.75]);

        $this->assertEquals($active->id, CreditBand::findBandForUnits(1000)->id);
    }

    public function test_minimum_purchase_returns_lowest_active_band(): void
    {
        CreditBand::factory()->create(['min_units' => 100, 'price_per_unit' => 5.00]);
        CreditBand::factory()->create(['min_units' => 500, 'price_per_unit' => 4.50]);

        $this->assertEquals(100, CreditBand::minimumPurchase());
    }

    public function test_minimum_purchase_returns_zero_when_no_bands(): void
    {
        $this->assertEquals(0, CreditBand::minimumPurchase());
    }
}
