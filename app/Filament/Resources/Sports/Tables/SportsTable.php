<?php

namespace App\Filament\Resources\Sports\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['templates', 'orders']))
            ->columns([
                TextColumn::make('name')
                    ->label('Môn')
                    ->description(fn ($record): string => $record->code)
                    ->searchable(),
                TextColumn::make('config.sizes')
                    ->label('Size')
                    ->badge(),
                TextColumn::make('templates_count')
                    ->label('Số mẫu'),
                TextColumn::make('orders_count')
                    ->label('Số đơn'),
            ])
            // Môn đã có mẫu/đơn không xoá được (khoá ngoại restrict), nên không có nút xoá ở đây.
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
