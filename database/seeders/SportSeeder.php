<?php

namespace Database\Seeders;

use App\Models\Sport;
use Illuminate\Database\Seeder;

class SportSeeder extends Seeder
{
    public function run(): void
    {
        $sizes = ['S', 'M', 'L', 'XL', '2XL', '3XL'];

        $sports = [
            'football' => [
                'name' => 'Bóng đá',
                'config' => [
                    'sizes' => $sizes,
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
            ],
            'badminton' => [
                'name' => 'Cầu lông',
                'config' => [
                    'sizes' => $sizes,
                    'number' => ['required' => false, 'min' => 0, 'max' => 99],
                    'roles' => null,
                    'gender' => ['male' => 'Nam', 'female' => 'Nữ'],
                    'bottom_types' => ['shorts' => 'Quần', 'skirt' => 'Váy'],
                    'sleeveless' => false,
                    'bundles' => [
                        'shirt_bottom' => 'Áo + quần/váy',
                        'shirt' => 'Chỉ áo',
                    ],
                ],
            ],
            'basketball' => [
                'name' => 'Bóng rổ',
                'config' => [
                    'sizes' => $sizes,
                    'number' => ['required' => true, 'min' => 0, 'max' => 99], // giữ "00" vì number là chuỗi
                    'roles' => null,
                    'gender' => null,
                    'bottom_types' => null,
                    'sleeveless' => true,
                    'bundles' => [
                        'shirt_shorts' => 'Áo + quần',
                        'shirt' => 'Chỉ áo',
                    ],
                ],
            ],
        ];

        foreach ($sports as $code => $data) {
            Sport::updateOrCreate(['code' => $code], $data);
        }
    }
}
