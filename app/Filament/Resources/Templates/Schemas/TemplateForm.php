<?php

namespace App\Filament\Resources\Templates\Schemas;

use App\Enums\ColorGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class TemplateForm
{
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
                        ToggleButtons::make('color_groups')
                            ->label('Nhóm màu (bộ lọc)')
                            ->helperText('Áo sọc, phối màu thì chọn nhiều màu. Màu đầu tiên dùng tô hình áo minh hoạ khi chưa có ảnh.')
                            ->options(collect(ColorGroup::cases())->mapWithKeys(fn (ColorGroup $group): array => [
                                $group->value => new HtmlString(
                                    '<span title="'.e($group->label()).'" style="display:inline-block;width:1.5rem;height:1.5rem;border-radius:9999px;'
                                    ."background:{$group->value};border:1px solid #888\"></span>"
                                ),
                            ])
                                ->toArray())
                            ->multiple()
                            ->inline(),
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
                    ->description('Nên dùng ảnh vuông, áo nằm giữa. Mẫu chưa có ảnh sẽ hiện hình áo minh hoạ theo nhóm màu đầu tiên.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('image_path')
                            ->label('Mặt trước (ảnh chính)')
                            ->image()
                            ->disk('public')
                            ->directory('templates')
                            ->maxSize(4096),
                        FileUpload::make('back_image_path')
                            ->label('Mặt sau')
                            ->helperText('Để trống chỗ in tên và số: khách gõ tên, số sẽ thấy in thử lên ảnh này.')
                            ->image()
                            ->disk('public')
                            ->directory('templates')
                            ->maxSize(4096),
                        FileUpload::make('gallery_paths')
                            ->label('Ảnh thực tế')
                            ->helperText('Ảnh đội đã mặc, ảnh cận vải, đường may... Kéo để đổi thứ tự.')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(8)
                            ->disk('public')
                            ->directory('templates/gallery')
                            ->maxSize(4096)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
