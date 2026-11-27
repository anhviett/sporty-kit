<?php

namespace App\Filament\Imports;

use App\Models\Fabric;

/**
 * Nhập loại vải. Vải trùng tên được cập nhật giá và trạng thái.
 */
class FabricImporter extends SpreadsheetImporter
{
    public static function model(): string
    {
        return Fabric::class;
    }

    public static function label(): string
    {
        return 'loại vải';
    }

    public static function columns(): array
    {
        return [
            'name' => ['label' => 'Tên vải', 'aliases' => ['tên', 'vải', 'name'], 'required' => true, 'example' => 'Thun lạnh mè'],
            'extra_price' => ['label' => 'Phụ thu', 'aliases' => ['phụ thu mỗi bộ', 'giá thêm', 'extra price'], 'example' => '10000'],
            'sort_order' => ['label' => 'Thứ tự', 'aliases' => ['sort order'], 'example' => '10'],
            'is_active' => ['label' => 'Đang bán', 'aliases' => ['active', 'is active'], 'example' => 'Có'],
        ];
    }

    protected function saveRow(array $data): bool
    {
        $fabric = Fabric::query()->firstOrNew(['name' => trim((string) $data['name'])]);

        if ($data['extra_price'] !== null) {
            $fabric->extra_price = $this->toAmount($data['extra_price'], 'Phụ thu');
        }

        if ($data['sort_order'] !== null) {
            $fabric->sort_order = $this->toAmount($data['sort_order'], 'Thứ tự') ?? 0;
        }

        $fabric->is_active = $this->toBool($data['is_active'], $fabric->exists ? $fabric->is_active : true);

        $isNew = ! $fabric->exists;
        $fabric->save();

        return $isNew;
    }
}
