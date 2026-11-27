<?php

namespace App\Filament\Imports;

use App\Models\Customer;
use InvalidArgumentException;

/**
 * Nhập khách hàng. Số điện thoại không dùng để nhận diện khách (xem migration customers),
 * nên mỗi dòng luôn tạo một khách mới.
 */
class CustomerImporter extends SpreadsheetImporter
{
    public static function model(): string
    {
        return Customer::class;
    }

    public static function label(): string
    {
        return 'khách hàng';
    }

    public static function columns(): array
    {
        return [
            'name' => ['label' => 'Tên khách', 'aliases' => ['tên', 'họ tên', 'name'], 'required' => true, 'example' => 'Nguyễn Văn A'],
            'phone' => ['label' => 'Số điện thoại', 'aliases' => ['sđt', 'sdt', 'điện thoại', 'phone'], 'example' => '0901234567'],
            'zalo' => ['label' => 'Zalo', 'aliases' => [], 'example' => '0901234567'],
        ];
    }

    protected function saveRow(array $data): bool
    {
        $phone = $data['phone'] !== null ? preg_replace('/[^\d+]/', '', $data['phone']) : null;

        // Excel hay làm mất số 0 đầu của số điện thoại lưu dạng số.
        if ($phone !== null && preg_match('/^[1-9]\d{8}$/', $phone)) {
            $phone = '0'.$phone;
        }

        if ($phone !== null && strlen($phone) > 20) {
            throw new InvalidArgumentException('"Số điện thoại" quá dài.');
        }

        Customer::query()->create([
            'name' => mb_substr(trim((string) $data['name']), 0, 255),
            'phone' => $phone ?: null,
            'zalo' => $data['zalo'] !== null ? mb_substr($data['zalo'], 0, 50) : null,
        ]);

        return true;
    }
}
