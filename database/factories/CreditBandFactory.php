<?php

namespace Database\Factories;

use App\Models\CreditBand;
use Illuminate\Database\Eloquent\Factories\Factory;

class CreditBandFactory extends Factory
{
    protected $model = CreditBand::class;

    public function definition(): array
    {
        return [
            'min_units' => $this->faker->unique()->numberBetween(50, 5000),
            'price_per_unit' => $this->faker->randomFloat(2, 1, 10),
            'is_active' => true,
        ];
    }
}
