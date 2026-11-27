<?php

namespace App\Filament\Resources\RosterImports\Tables;

use App\Models\RosterImport;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RosterImportsTable
{
    public const array SOURCES = ['paste' => 'Dán chữ', 'image' => 'Ảnh chụp', 'excel' => 'File Excel', 'self_fill' => 'Tự điền'];

    public const array STATUSES = ['pending' => 'Đang chờ', 'parsed' => 'Đã tách', 'failed' => 'Lỗi', 'applied' => 'Đã áp dụng'];

    public const array STATUS_COLORS = ['pending' => 'gray', 'parsed' => 'info', 'failed' => 'danger', 'applied' => 'success'];

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('order')->withCount('members'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.code')
                    ->label('Đơn')
                    ->searchable(),
                TextColumn::make('source')
                    ->label('Nguồn')
                    ->formatStateUsing(fn (string $state): string => self::SOURCES[$state] ?? $state),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('parser')
                    ->label('Cách tách')
                    ->formatStateUsing(fn (?string $state): string => $state === 'ai' ? 'AI' : 'Quy tắc')
                    ->placeholder('—'),
                TextColumn::make('members_count')
                    ->label('Số dòng'),
                TextColumn::make('avg_confidence')
                    ->label('Tin cậy')
                    ->formatStateUsing(fn (?float $state): string => $state === null ? '—' : round($state * 100).'%')
                    ->color(fn (RosterImport $record): ?string => $record->avg_confidence !== null && $record->avg_confidence < 0.7 ? 'warning' : null),
                TextColumn::make('tokens_used')
                    ->label('Token')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Thời điểm')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('source')
                    ->label('Nguồn')
                    ->options(self::SOURCES),
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(self::STATUSES),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
