<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case RosterLocked = 'roster_locked';
    case Deposited = 'deposited';
    case Producing = 'producing';
    case Qc = 'qc';
    case Shipping = 'shipping';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Đang tạo đơn',
            self::RosterLocked => 'Đã chốt danh sách',
            self::Deposited => 'Đã cọc',
            self::Producing => 'Đang sản xuất',
            self::Qc => 'Kiểm tra chất lượng',
            self::Shipping => 'Đang giao',
            self::Done => 'Hoàn tất',
            self::Cancelled => 'Đã huỷ',
        };
    }

    /**
     * Vị trí trên thanh tiến độ 5 bước của trang theo dõi (Orders/Track):
     * 0 Nhận đơn và cọc · 1 Duyệt mẫu và danh sách · 2 In và may · 3 Kiểm hàng · 4 Giao.
     * Trả về 5 khi mọi bước đã xong.
     */
    public function trackStep(): int
    {
        return match ($this) {
            self::Draft, self::RosterLocked, self::Cancelled => 0,
            self::Deposited => 1,
            self::Producing => 2,
            self::Qc => 3,
            self::Shipping => 4,
            self::Done => 5,
        };
    }

    /** Nhãn cho Filament (select, badge, filter). */
    public function getLabel(): string
    {
        return $this->label();
    }

    /** Màu badge trong trang quản trị. */
    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::RosterLocked, self::Deposited => 'info',
            self::Producing, self::Qc => 'warning',
            self::Shipping => 'primary',
            self::Done => 'success',
            self::Cancelled => 'danger',
        };
    }
}
