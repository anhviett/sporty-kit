<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Tổng quan')
                    ->columns(3)
                    ->columnSpan(2)
                    ->schema([
                        TextEntry::make('code')
                            ->label('Mã đơn / nội dung CK')
                            ->copyable()
                            ->weight(FontWeight::Bold),
                        TextEntry::make('status')
                            ->label('Trạng thái')
                            ->badge(),
                        TextEntry::make('sport.name')
                            ->label('Môn'),
                        TextEntry::make('print_mode')
                            ->label('Kiểu in')
                            ->badge()
                            ->color(fn (Order $record): string => $record->print_mode->requiresName() ? 'gray' : 'warning'),
                        TextEntry::make('print_color')
                            ->label('Màu chữ in')
                            ->badge(),
                        TextEntry::make('team.name')
                            ->label('Đội'),
                        TextEntry::make('captain_name')
                            ->label('Người đặt'),
                        TextEntry::make('phone')
                            ->label('Điện thoại')
                            ->copyable()
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->copyable()
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label('Ngày đặt')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('roster_locked_at')
                            ->label('Chốt danh sách')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Chưa chốt'),
                        TextEntry::make('due_date')
                            ->label('Hẹn giao')
                            ->date('d/m/Y')
                            ->color(fn (Order $record): ?string => $record->due_date?->lt(today()) ? 'danger' : null)
                            ->placeholder('—'),
                        TextEntry::make('factory_note')
                            ->label('Ghi chú cho xưởng')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                Section::make('Logo & mẫu')
                    ->columnSpan(1)
                    ->schema([
                        ImageEntry::make('logo_path')
                            ->label('Logo đội')
                            ->disk('public')
                            ->imageHeight(160)
                            ->placeholder('Chưa có logo'),
                        ImageEntry::make('design_path')
                            ->label('Mẫu đã chốt với khách')
                            ->disk('public')
                            ->imageHeight(160)
                            ->visible(fn (Order $record): bool => filled($record->design_path)),
                    ]),
                Section::make('Tiền')
                    ->columns(3)
                    ->columnSpan(2)
                    ->schema([
                        TextEntry::make('qty')
                            ->label('Số bộ'),
                        self::money('unit_price', 'Đơn giá'),
                        self::money('total', 'Tổng tiền')
                            ->weight(FontWeight::Bold),
                        self::money('deposit', 'Cọc cần thu'),
                        TextEntry::make('paid')
                            ->label('Đã nhận')
                            ->state(fn (Order $record): int => self::paidAmount($record))
                            ->money('VND', locale: 'vi')
                            ->color('success'),
                        TextEntry::make('remaining')
                            ->label('Còn lại')
                            ->state(fn (Order $record): ?int => $record->total === null ? null : max(0, $record->total - self::paidAmount($record)))
                            ->money('VND', locale: 'vi')
                            ->placeholder('—')
                            ->color('warning'),
                    ]),
                Section::make('Link cho khách')
                    ->description('Không cần đăng nhập, đừng gửi nhầm người.')
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('manage_link')
                            ->label('Quản lý đơn (đội trưởng)')
                            ->helperText(fn (Order $record): ?string => $record->roster_locked_at === null ? 'Gửi link này cho đội trưởng qua Zalo để nhập danh sách.' : null)
                            ->state(fn (Order $record): string => route('orders.manage', $record->manage_token))
                            ->url(fn (Order $record): string => route('orders.manage', $record->manage_token), shouldOpenInNewTab: true)
                            ->copyable()
                            ->limit(40),
                        TextEntry::make('track_link')
                            ->label('Theo dõi đơn')
                            ->state(fn (Order $record): string => route('orders.track', $record->track_token))
                            ->url(fn (Order $record): string => route('orders.track', $record->track_token), shouldOpenInNewTab: true)
                            ->copyable()
                            ->limit(40),
                    ]),
            ]);
    }

    private static function money(string $name, string $label): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->money('VND', locale: 'vi')
            ->placeholder('—');
    }

    private static function paidAmount(Order $order): int
    {
        return (int) $order->payments()->where('status', PaymentStatus::Confirmed)->sum('amount');
    }
}
