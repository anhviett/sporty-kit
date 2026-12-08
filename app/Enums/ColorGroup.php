<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Nhóm màu của mẫu áo, dùng cho bộ lọc "Màu" ở trang Mẫu áo. Một mẫu thuộc được nhiều nhóm (áo sọc, phối màu).
 * Giá trị là tên màu CSS nên frontend dùng thẳng làm màu (vd. tô hình áo minh hoạ).
 */
enum ColorGroup: string implements HasLabel
{
    case Red = 'red';
    case Orange = 'orange';
    case Yellow = 'yellow';
    case Green = 'green';
    case Blue = 'blue';
    case Purple = 'purple';
    case Black = 'black';
    case White = 'white';

    public function label(): string
    {
        return match ($this) {
            self::Red => 'Đỏ',
            self::Orange => 'Cam',
            self::Yellow => 'Vàng',
            self::Green => 'Xanh lá',
            self::Blue => 'Xanh dương',
            self::Purple => 'Tím',
            self::Black => 'Đen',
            self::White => 'Trắng',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    /**
     * Danh sách cho bộ lọc ở trang khách.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $group): array => ['value' => $group->value, 'label' => $group->label()], self::cases());
    }
}
