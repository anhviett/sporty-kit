<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Payment;
use Filament\Infolists\Components\CodeEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Khoản thanh toán')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('order.code')
                            ->label('Đơn hàng')
                            ->url(fn (Payment $record): ?string => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null)
                            ->placeholder('Chưa khớp đơn'),
                        TextEntry::make('amount')
                            ->label('Số tiền')
                            ->money('VND', locale: 'vi')
                            ->weight(FontWeight::Bold),
                        TextEntry::make('status')
                            ->label('Trạng thái')
                            ->badge(),
                        TextEntry::make('transfer_content')
                            ->label('Nội dung CK')
                            ->placeholder('—'),
                        TextEntry::make('provider')
                            ->label('Nguồn')
                            ->formatStateUsing(fn (string $state): string => PaymentForm::PROVIDERS[$state] ?? $state),
                        TextEntry::make('provider_txn_id')
                            ->label('Mã giao dịch')
                            ->placeholder('—'),
                        TextEntry::make('paid_at')
                            ->label('Thời điểm nhận')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label('Ghi nhận lúc')
                            ->dateTime('d/m/Y H:i'),
                    ]),
                Section::make('Dữ liệu gốc từ webhook')
                    ->collapsed()
                    ->columnSpanFull()
                    ->visible(fn (Payment $record): bool => filled($record->raw_payload))
                    ->schema([
                        CodeEntry::make('raw_payload')
                            ->hiddenLabel(),
                    ]),
            ]);
    }
}
