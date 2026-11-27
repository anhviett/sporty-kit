<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\RosterImport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RosterImport>
 */
class RosterImportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'source' => 'paste',
            'raw_text' => 'Minh - 10 - L',
            'parser' => 'regex',
            'status' => 'applied',
        ];
    }
}
