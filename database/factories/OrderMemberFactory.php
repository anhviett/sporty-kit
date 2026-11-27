<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\OrderMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderMember>
 */
class OrderMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory(),
            'order_id' => fn (array $attributes): int => OrderItem::findOrFail((int) $attributes['order_item_id'])->order_id,
            'print_name' => mb_strtoupper(fake()->firstName()),
            'number' => (string) fake()->numberBetween(1, 99),
            'size' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'size_source' => 'parsed',
        ];
    }

    /**
     * Dòng thiếu size (cần đội trưởng sửa trước khi chốt).
     */
    public function missingSize(): static
    {
        return $this->state(fn (): array => [
            'size' => null,
            'size_source' => null,
            'flag' => 'missing_size',
            'flag_note' => 'Thiếu size.',
        ]);
    }
}
