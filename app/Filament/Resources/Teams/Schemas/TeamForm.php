<?php

namespace App\Filament\Resources\Teams\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TeamForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Đội')
                    ->columns(2)
                    ->schema([
                        Select::make('customer_id')
                            ->label('Khách hàng')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        ...self::fields(),
                    ]),
            ]);
    }

    /**
     * Các ô dùng chung cho form đội và relation manager trong trang khách hàng.
     *
     * @return list<Component>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->label('Tên đội')
                ->required()
                ->maxLength(255),
            FileUpload::make('logo_path')
                ->label('Logo')
                ->image()
                ->disk('public')
                ->directory('logos')
                ->maxSize(4096),
            Repeater::make('logo_colors')
                ->label('Màu trích từ logo')
                ->simple(ColorPicker::make('color')->required())
                ->defaultItems(0)
                ->reorderable(false),
        ];
    }
}
