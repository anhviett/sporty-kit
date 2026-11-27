<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Các dòng áo của đơn (áo chính, áo thủ môn, áo dự bị...). */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Dòng áo';

    protected static ?string $modelLabel = 'dòng áo';

    public const array KINDS = [
        'main' => 'Áo chính',
        'goalkeeper' => 'Áo thủ môn',
        'reserve' => 'Áo dự bị',
        'custom' => 'Khác',
    ];

    private function order(): Order
    {
        /** @var Order */
        return $this->getOwnerRecord();
    }

    public function form(Schema $schema): Schema
    {
        $order = $this->order();

        return $schema
            ->columns(2)
            ->components([
                Select::make('kind')
                    ->label('Loại')
                    ->options(self::KINDS)
                    ->default('main')
                    ->required(),
                TextInput::make('label')
                    ->label('Tên dòng')
                    ->placeholder('Áo thi đấu')
                    ->required()
                    ->maxLength(255),
                Select::make('template_id')
                    ->label('Mẫu')
                    ->relationship('template', 'name', fn (Builder $query): Builder => $query->where('sport_id', $order->sport_id))
                    ->preload(),
                Select::make('fabric_id')
                    ->label('Chất vải')
                    ->relationship('fabric', 'name')
                    ->preload(),
                Select::make('bundle')
                    ->label('Gói')
                    ->options($order->sport?->bundles() ?? [])
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Thứ tự')
                    ->numeric()
                    ->default(0)
                    ->required(),
                ColorPicker::make('primary_color')
                    ->label('Màu chính'),
                ColorPicker::make('secondary_color')
                    ->label('Màu phụ'),
                TextInput::make('qty')
                    ->label('Số lượng')
                    ->helperText('Tự đếm từ danh sách thành viên.')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('unit_price')
                    ->label('Đơn giá')
                    ->numeric()
                    ->minValue(0)
                    ->suffix('đ'),
            ]);
    }

    public function table(Table $table): Table
    {
        $bundles = $this->order()->sport?->bundles() ?? [];

        return $table
            ->recordTitleAttribute('label')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['template', 'fabric']))
            ->columns([
                TextColumn::make('label')
                    ->label('Dòng áo')
                    ->description(fn ($record): string => self::KINDS[$record->kind] ?? $record->kind),
                TextColumn::make('template.name')
                    ->label('Mẫu')
                    ->placeholder('—'),
                TextColumn::make('fabric.name')
                    ->label('Vải')
                    ->placeholder('—'),
                TextColumn::make('bundle')
                    ->label('Gói')
                    ->formatStateUsing(fn (string $state): string => $bundles[$state] ?? $state),
                ColorColumn::make('primary_color')
                    ->label('Màu'),
                TextColumn::make('qty')
                    ->label('SL')
                    ->alignEnd(),
                TextColumn::make('unit_price')
                    ->label('Đơn giá')
                    ->money('VND', locale: 'vi')
                    ->placeholder('—')
                    ->alignEnd(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
