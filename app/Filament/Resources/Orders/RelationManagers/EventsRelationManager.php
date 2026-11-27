<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Enums\OrderStatus;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Lịch sử trạng thái của đơn. Mốc mới được tạo qua nút "Đổi trạng thái";
 * ở đây chỉ sửa ghi chú/ảnh hoặc ẩn mốc khỏi trang theo dõi của khách.
 */
class EventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    protected static ?string $title = 'Lịch sử';

    protected static ?string $modelLabel = 'mốc tiến độ';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('note')
                    ->label('Ghi chú')
                    ->rows(3)
                    ->columnSpanFull(),
                FileUpload::make('photo_path')
                    ->label('Ảnh')
                    ->image()
                    ->disk('public')
                    ->directory('order-events'),
                Toggle::make('is_public')
                    ->label('Hiện cho khách'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Thời điểm')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderStatus::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state): string => OrderStatus::tryFrom($state)?->getColor() ?? 'gray'),
                TextColumn::make('note')
                    ->label('Ghi chú')
                    ->wrap()
                    ->placeholder('—'),
                ImageColumn::make('photo_path')
                    ->label('Ảnh')
                    ->disk('public'),
                IconColumn::make('is_public')
                    ->label('Khách thấy')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
