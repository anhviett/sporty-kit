<?php

namespace App\Filament\Resources\Sports\Tables;

use App\Models\Sport;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Authorization\DenyResponse;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;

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
            // Môn đã có mẫu / đơn không xoá được (Sport::deletionBlocker): nút xoá mờ đi, rê chuột thấy lý do.
            // Kiểm tra ngay trên action vì super admin bỏ qua policy (Gate::before).
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->disabled(fn (Sport $record): bool => filled($record->deletionBlocker()))
                    ->tooltip(fn (Sport $record): ?string => $record->deletionBlocker()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords(fn (Sport $record): Response => blank($record->deletionBlocker())
                            ? Response::allow()
                            : DenyResponse::make('sport_in_use', message: fn (int $failureCount, int $totalCount): string => $failureCount === $totalCount
                                ? 'Các môn đã chọn đều đã có mẫu hoặc đơn nên không xoá được.'
                                : "{$failureCount} môn đã có mẫu hoặc đơn nên không xoá được.")),
                ]),
            ]);
    }
}
