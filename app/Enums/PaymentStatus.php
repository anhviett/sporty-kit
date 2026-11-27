<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    /** Số tiền hoặc nội dung chuyển khoản không khớp đơn, cần kiểm tra tay. */
    case Mismatch = 'mismatch';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã nhận',
            self::Mismatch => 'Không khớp',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'success',
            self::Mismatch => 'danger',
        };
    }
}
