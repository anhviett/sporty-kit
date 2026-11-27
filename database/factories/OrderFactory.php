<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Sport;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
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
            'team_id' => Team::factory(),
            'status' => OrderStatus::Draft,
            'captain_name' => fake()->name(),
            'phone' => '09'.fake()->numerify('########'),
            'qty' => 15,
        ];
    }

    /**
     * Đơn đã chốt danh sách, đang chờ cọc.
     */
    public function locked(): static
    {
        return $this->state(fn (): array => [
            'status' => OrderStatus::RosterLocked,
            'roster_locked_at' => now(),
        ]);
    }
}
