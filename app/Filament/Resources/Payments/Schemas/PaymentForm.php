<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PaymentForm
{
    public const array PROVIDERS = ['manual' => 'Nhập tay', 'sepay' => 'SePay', 'casso' => 'Casso'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Khoản thanh toán')
                    ->columns(2)
                    ->schema([
                        Select::make('order_id')
                            ->label('Đơn hàng')
                            ->relationship('order', 'code')
                            ->getOptionLabelFromRecordUsing(fn (Order $record): string => $record->code.' · '.$record->captain_name)
                            ->searchable(['code', 'captain_name', 'phone'])
                            ->live()
                            ->afterStateUpdated(fn (?string $state, Set $set) => $set('transfer_content', $state ? Order::find($state)?->code : null))
                            ->helperText('Để trống nếu chưa khớp được đơn nào.'),
                        ...self::fields(),
                    ]),
            ]);
    }

    /**
     * Các ô dùng chung cho trang Thanh toán và tab Thanh toán trong đơn.
     *
     * @return list<Component>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('amount')
                ->label('Số tiền')
                ->numeric()
                ->minValue(1)
                ->suffix('đ')
                ->required(),
            TextInput::make('transfer_content')
                ->label('Nội dung chuyển khoản')
                ->maxLength(255),
            Select::make('status')
                ->label('Trạng thái')
                ->options(PaymentStatus::class)
                ->default(PaymentStatus::Pending)
                ->required(),
            Select::make('provider')
                ->label('Nguồn')
                ->options(self::PROVIDERS)
                ->default('manual')
                ->required(),
            DateTimePicker::make('paid_at')
                ->label('Thời điểm nhận')
                ->seconds(false),
            TextInput::make('provider_txn_id')
                ->label('Mã giao dịch ngân hàng')
                ->unique(ignoreRecord: true)
                ->maxLength(255),
        ];
    }
}
