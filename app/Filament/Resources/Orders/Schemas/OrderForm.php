<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Models\Team;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Đơn hàng')
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        Select::make('team_id')
                            ->label('Đội')
                            ->relationship('team', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Team $record): string => $record->name.' · '.$record->customer?->name)
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('sport_id')
                            ->label('Môn')
                            ->relationship('sport', 'name')
                            ->preload()
                            ->required(),
                        TextInput::make('captain_name')
                            ->label('Người đặt')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Điện thoại')
                            ->tel()
                            ->maxLength(20),
                        // Sau khi tạo, đổi trạng thái bằng nút "Đổi trạng thái" để có mốc tiến độ cho khách.
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options(OrderStatus::class)
                            ->default(OrderStatus::Draft)
                            ->required()
                            ->visibleOn('create'),
                        DatePicker::make('due_date')
                            ->label('Hẹn giao'),
                        Textarea::make('factory_note')
                            ->label('Ghi chú cho xưởng')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Logo')
                    ->columnSpan(1)
                    ->schema([
                        FileUpload::make('logo_path')
                            ->hiddenLabel()
                            ->image()
                            ->disk('public')
                            ->directory('logos')
                            ->maxSize(4096),
                    ]),
                Section::make('Tiền')
                    ->description('Được chụp lại khi đội trưởng chốt danh sách. Chỉ sửa khi cần điều chỉnh tay.')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('qty')
                            ->label('Số bộ')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        self::money('unit_price', 'Đơn giá'),
                        self::money('total', 'Tổng tiền'),
                        self::money('deposit', 'Tiền cọc'),
                    ]),
            ]);
    }

    private static function money(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue(0)
            ->suffix('đ');
    }
}
