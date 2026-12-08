<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Màu chữ in tên, số lên áo, khách chọn cho cả đơn. Giá trị là tên màu CSS.
 */
enum PrintColor: string implements HasLabel
{
    case White = 'white';
    case Black = 'black';

    public function label(): string
    {
        return match ($this) {
            self::White => 'Trắng',
            self::Black => 'Đen',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
