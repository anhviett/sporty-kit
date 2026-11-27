<?php

namespace Database\Factories;

use App\Models\PriceTier;
use App\Models\Sport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceTier>
 */
class PriceTierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sport_id' => Sport::factory(),
            'bundle' => 'shirt_shorts',
            'min_qty' => 10,
            'unit_price' => 150000,
        ];
    }
}
