<?php

namespace Database\Factories;

use App\Models\Sport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sport>
 */
class SportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('sport-????'),
            'name' => 'Bóng đá',
            'config' => [
                'sizes' => ['S', 'M', 'L', 'XL', '2XL', '3XL'],
                'number' => ['required' => true, 'min' => 0, 'max' => 99],
                'roles' => ['outfield' => 'Cầu thủ', 'goalkeeper' => 'Thủ môn'],
                'gender' => null,
                'bottom_types' => null,
                'sleeveless' => false,
                'bundles' => [
                    'shirt_shorts' => 'Áo + quần',
                    'shirt' => 'Chỉ áo',
                    'shirt_shorts_socks' => 'Áo + quần + tất',
                ],
            ],
        ];
    }
}
