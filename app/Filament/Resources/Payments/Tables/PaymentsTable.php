<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\Actions\ConfirmPaymentAction;
use App\Filament\Resources\Payments\Schemas\PaymentForm;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table, bool $showOrder = true): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('order'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.code')
                    ->label('Đơn')
                    ->searchable()
                    ->placeholder('Chưa khớp')
                    ->visible($showOrder),
                TextColumn::make('amount')
                    ->label('Số tiền')
                    ->money('VND', locale: 'vi')
                    ->alignEnd()
                    ->sortable()
                    ->summarize(Sum::make()->label('Tổng')->money('VND', locale: 'vi')),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge(),
                TextColumn::make('transfer_content')
                    ->label('Nội dung CK')
                    ->searchable()
                    ->limit(30)
                    ->placeholder('—'),
                TextColumn::make('provider')
                    ->label('Nguồn')
                    ->formatStateUsing(fn (string $state): string => PaymentForm::PROVIDERS[$state] ?? $state)
                    ->toggleable(),
                TextColumn::make('paid_at')
                    ->label('Nhận lúc')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Ghi nhận')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(PaymentStatus::class),
                SelectFilter::make('provider')
                    ->label('Nguồn')
                    ->options(PaymentForm::PROVIDERS),
                Filter::make('unmatched')
                    ->label('Chưa khớp đơn')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNull('order_id'))
                    ->visible($showOrder),
            ])
            ->recordActions([
                ConfirmPaymentAction::make(),
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
