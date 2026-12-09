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
                ['Mẫu 01 · Sọc dọc', ['green', 'white']],
                ['Mẫu 02 · Trơn viền', ['blue']],
                ['Mẫu 03 · Chéo vai', ['white']],
                ['Mẫu 04 · Hai tông', ['red', 'black']],
                ['Mẫu 05 · Cổ bo', ['yellow']],
                ['Mẫu 06 · Họa tiết', ['purple', 'orange']],
            ],
            'badminton' => [
                ['Mẫu 11 · Phối tay', ['blue', 'white']],
                ['Mẫu 12 · Gradient', ['red', 'orange']],
            ],
            'basketball' => [
                ['Mẫu 21 · Ba lỗ viền', ['yellow']],
                ['Mẫu 22 · Trơn số lớn', ['red']],
            ],
        ];

        foreach ($templates as $code => $items) {
            $sport = Sport::query()->where('code', $code)->firstOrFail();

            foreach ($items as $order => [$name, $colorGroups]) {
                Template::updateOrCreate(
                    ['sport_id' => $sport->id, 'name' => $name],
                    ['color_groups' => $colorGroups, 'is_active' => true, 'sort_order' => $order],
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
