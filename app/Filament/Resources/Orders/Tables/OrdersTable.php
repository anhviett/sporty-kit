<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Actions\ChangeOrderStatusAction;
use App\Models\Order;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['team.customer', 'sport']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Mã đơn')
                    ->searchable()
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->copyable(),
                TextColumn::make('team.name')
                    ->label('Đội')
                    ->description(fn (Order $record): string => trim($record->captain_name.' · '.$record->phone, ' ·'))
                    ->searchable(),
                TextColumn::make('captain_name')
                    ->label('Người đặt')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')
                    ->label('Điện thoại')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sport.name')
                    ->label('Môn')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->sortable(),
                TextColumn::make('qty')
                    ->label('Số bộ')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Tổng tiền')
                    ->money('VND', locale: 'vi')
                    ->alignEnd()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('due_date')
                    ->label('Hẹn giao')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (Order $record): ?string => self::isOverdue($record) ? 'danger' : null)
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Ngày đặt')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(OrderStatus::class)
                    ->multiple(),
                SelectFilter::make('sport')
                    ->label('Môn')
                    ->relationship('sport', 'name'),
                Filter::make('overdue')
                    ->label('Trễ hẹn giao')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query
                        ->whereDate('due_date', '<', today())
                        ->whereNotIn('status', [OrderStatus::Done, OrderStatus::Cancelled])),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label('Đặt từ ngày'),
                        DatePicker::make('until')->label('Đến ngày'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, string $date): Builder => $q->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make([
                    ChangeOrderStatusAction::make(),
                    EditAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function isOverdue(Order $order): bool
    {
        return $order->due_date !== null
            && $order->due_date->lt(today())
            && ! in_array($order->status, [OrderStatus::Done, OrderStatus::Cancelled], true);
    }
}
