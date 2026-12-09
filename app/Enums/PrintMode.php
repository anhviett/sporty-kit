<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Xưởng in gì lên áo. Size luôn bắt buộc (để may), tên chỉ bắt buộc khi in tên.
 */
enum PrintMode: string implements HasLabel
{
    case NameNumber = 'name_number';
    case NumberOnly = 'number_only';

    public function label(): string
    {
        return match ($this) {
            self::NameNumber => 'In tên + số',
            self::NumberOnly => 'Chỉ in số',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function requiresName(): bool
    {
        return $this === self::NameNumber;
    }
}
