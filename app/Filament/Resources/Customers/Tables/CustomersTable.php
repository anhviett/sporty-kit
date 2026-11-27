<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['teams', 'orders']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Tên')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Điện thoại')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—'),
                TextColumn::make('zalo')
                    ->label('Zalo')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('teams_count')
                    ->label('Số đội')
                    ->sortable(),
                TextColumn::make('orders_count')
                    ->label('Số đơn')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // Khách đã có đội không xoá được (khoá ngoại restrict).
                DeleteAction::make()
                    ->hidden(fn (Customer $record): bool => $record->teams_count > 0),
            ]);
    }
}
