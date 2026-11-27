<?php

namespace Database\Seeders;

use App\Models\Fabric;
use App\Models\PriceTier;
use App\Models\Sport;
use App\Models\Template;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu mẫu cho trang Mẫu áo: mẫu theo từng môn, loại vải, bậc giá.
 * Giá để null (hiện "[giá]") cho tới khi shop nhập giá thật trong trang quản trị.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'football' => [
                ['Mẫu 01 · Sọc dọc', '#97FB57', 'xanh'],
                ['Mẫu 02 · Trơn viền', '#60A5FA', 'xanh'],
                ['Mẫu 03 · Chéo vai', '#FFFFFF', null],
                ['Mẫu 04 · Hai tông', '#F87171', 'do'],
                ['Mẫu 05 · Cổ bo', '#FBBF24', 'vang'],
                ['Mẫu 06 · Họa tiết', '#C084FC', null],
            ],
            'badminton' => [
                ['Mẫu 11 · Phối tay', '#60A5FA', 'xanh'],
                ['Mẫu 12 · Gradient', '#F87171', 'do'],
            ],
            'basketball' => [
                ['Mẫu 21 · Ba lỗ viền', '#FBBF24', 'vang'],
                ['Mẫu 22 · Trơn số lớn', '#F87171', 'do'],
            ],
        ];

        foreach ($templates as $code => $items) {
            $sport = Sport::query()->where('code', $code)->firstOrFail();

            foreach ($items as $order => [$name, $color, $group]) {
                Template::updateOrCreate(
                    ['sport_id' => $sport->id, 'name' => $name],
                    ['color' => $color, 'color_group' => $group, 'is_active' => true, 'sort_order' => $order],
                );
            }

            foreach (array_keys($sport->setting('bundles', [])) as $bundle) {
                foreach ([10, 20, 40] as $minQty) {
                    PriceTier::firstOrCreate(
                        ['sport_id' => $sport->id, 'bundle' => $bundle, 'min_qty' => $minQty],
                        ['unit_price' => null],
                    );
                }
            }
        }

        Fabric::firstOrCreate(['name' => 'Thun lạnh [tên vải]'], ['extra_price' => 0, 'sort_order' => 0]);
        Fabric::firstOrCreate(['name' => 'Thun cá sấu [tên vải]'], ['extra_price' => null, 'sort_order' => 1]);
    }
}
