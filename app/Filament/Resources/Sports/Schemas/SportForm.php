<?php

namespace App\Filament\Resources\Sports\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Form môn thể thao. Các ô "config.*" đọc/ghi thẳng vào cột JSON sports.config
 * (xem SportSeeder để biết cấu trúc đầy đủ).
 */
class SportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin môn')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Mã môn')
                            ->helperText('Dùng trong link (?mon=...). Không đổi sau khi tạo.')
                            ->required()
                            ->alphaDash()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            ->disabledOn('edit'),
                        TextInput::make('name')
                            ->label('Tên hiển thị')
                            ->required()
                            ->maxLength(255),
                    ]),
                Section::make('Size và số áo')
                    ->columns(2)
                    ->schema([
                        TagsInput::make('config.sizes')
                            ->label('Các size')
                            ->placeholder('Thêm size, vd XL')
                            ->reorderable()
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('config.number.required')
                            ->label('Bắt buộc có số áo')
                            ->default(true),
                        Toggle::make('config.sleeveless')
                            ->label('Áo ba lỗ')
                            ->default(false),
                        TextInput::make('config.number.min')
                            ->label('Số nhỏ nhất')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        TextInput::make('config.number.max')
                            ->label('Số lớn nhất')
                            ->numeric()
                            ->default(99)
                            ->required()
                            ->gte('config.number.min'),
                    ]),
                Section::make('Gói bán')
                    ->description('Khoá viết liền không dấu (vd shirt_shorts), giá trị là tên hiển thị. Bảng giá theo số lượng nằm ở tab "Bảng giá" bên dưới.')
                    ->schema([
                        KeyValue::make('config.bundles')
                            ->hiddenLabel()
                            ->keyLabel('Mã gói')
                            ->valueLabel('Tên gói')
                            ->required(),
                    ]),
                Section::make('Tuỳ chọn thành viên')
                    ->description('Để trống nếu môn không dùng tuỳ chọn đó.')
                    ->columns(3)
                    ->collapsible()
                    ->schema([
                        self::optionalMap('config.roles', 'Vị trí', 'outfield'),
                        self::optionalMap('config.gender', 'Giới tính', 'male'),
                        self::optionalMap('config.bottom_types', 'Kiểu quần', 'shorts'),
                    ]),
            ]);
    }

    /** Ô khoá-giá trị lưu null khi trống, để code phía khách hiểu là "không dùng". */
    private static function optionalMap(string $name, string $label, string $keyExample): KeyValue
    {
        return KeyValue::make($name)
            ->label($label)
            ->keyLabel('Mã')
            ->keyPlaceholder($keyExample)
            ->valueLabel('Tên')
            ->dehydrateStateUsing(fn (?array $state): ?array => $state ?: null);
    }
}
