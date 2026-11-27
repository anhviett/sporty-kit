<?php

namespace App\Filament\Resources\Templates\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TemplateForm
{
    /** Khớp bộ lọc màu ở trang Mẫu áo (resources/js/pages/Templates/Index.vue). */
    public const array COLOR_GROUPS = ['do' => 'Đỏ', 'xanh' => 'Xanh', 'vang' => 'Vàng'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin mẫu')
                    ->columns(2)
                    ->schema([
                        Select::make('sport_id')
                            ->label('Môn')
                            ->relationship('sport', 'name')
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->label('Tên mẫu')
                            ->required()
                            ->maxLength(255),
                        ColorPicker::make('color')
                            ->label('Màu chính')
                            ->helperText('Dùng tô hình áo minh hoạ khi chưa có ảnh.')
                            ->required()
                            ->default('#97FB57'),
                        Select::make('color_group')
                            ->label('Nhóm màu (bộ lọc)')
                            ->options(self::COLOR_GROUPS)
                            ->placeholder('Không thuộc nhóm nào'),
                        TextInput::make('sort_order')
                            ->label('Thứ tự')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Đang bán')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Ảnh mẫu')
                    ->schema([
                        FileUpload::make('image_path')
                            ->hiddenLabel()
                            ->image()
                            ->disk('public')
                            ->directory('templates')
                            ->maxSize(4096),
                    ]),
            ]);
    }
}
