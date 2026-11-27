<?php

namespace App\Filament\Resources\Fabrics;

use App\Filament\Resources\Fabrics\Pages\ManageFabrics;
use App\Models\Fabric;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class FabricResource extends Resource
{
    protected static ?string $model = Fabric::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static string|UnitEnum|null $navigationGroup = 'Danh mục';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'chất vải';

    protected static ?string $pluralModelLabel = 'Chất vải';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Tên chất vải')
                    ->required()
                    ->maxLength(255),
                TextInput::make('extra_price')
                    ->label('Phụ thu mỗi bộ')
                    ->helperText('Để trống nếu chưa có giá.')
                    ->numeric()
                    ->minValue(0)
                    ->suffix('đ'),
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
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Tên chất vải')
                    ->searchable(),
                TextColumn::make('extra_price')
                    ->label('Phụ thu')
                    ->money('VND', locale: 'vi')
                    ->placeholder('Chưa có giá'),
                ToggleColumn::make('is_active')
                    ->label('Đang bán'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFabrics::route('/'),
        ];
    }
}
