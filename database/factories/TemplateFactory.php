<?php

namespace Database\Factories;

use App\Enums\ColorGroup;
use App\Models\Sport;
use App\Models\Template;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Template>
 */
class TemplateFactory extends Factory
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
            'name' => 'Mẫu '.fake()->numerify('##').' · '.fake()->randomElement(['Sọc dọc', 'Trơn viền', 'Chéo vai']),
            'color_groups' => [fake()->randomElement(ColorGroup::cases())->value],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
