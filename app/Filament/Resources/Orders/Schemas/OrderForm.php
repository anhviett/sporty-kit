<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\PrintColor;
use App\Enums\PrintMode;
use App\Models\Customer;
use App\Models\Team;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Đơn hàng')
                    ->columns(2)
                    ->columnSpan(2)
                    ->schema([
                        Select::make('team_id')
                            ->label('Đội')
                            ->relationship('team', 'name')
                            ->getOptionLabelFromRecordUsing(fn (Team $record): string => $record->name.' · '.$record->customer?->name)
                            ->searchable()
                            ->preload()
                            ->required()
                            // Khách chốt qua Zalo chưa có trong hệ thống: tạo khách + đội ngay tại đây.
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Tên đội')
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('customer_name')
                                    ->label('Đội trưởng')
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('customer_phone')
                                    ->label('Điện thoại')
                                    ->tel()
                                    ->required()
                                    ->maxLength(20),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $customer = Customer::create([
                                    'name' => $data['customer_name'],
                                    'phone' => $data['customer_phone'],
                                    'zalo' => $data['customer_phone'],
                                ]);

                                return $customer->teams()->create(['name' => $data['name']])->getKey();
                            })
                            ->createOptionAction(fn (Action $action): Action => $action
                                ->modalHeading('Thêm đội mới')
                                ->visible(fn (): bool => auth()->user()?->can('create', Team::class) ?? false))
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $customer = Team::query()->with('customer')->find($state)?->customer;

                                if ($customer !== null) {
                                    $set('captain_name', $customer->name);
                                    $set('phone', $customer->phone);
                                }
                            })
                            ->live(),
                        Select::make('sport_id')
                            ->label('Môn')
                            ->relationship('sport', 'name')
                            ->preload()
                            ->required(),
                        TextInput::make('captain_name')
                            ->label('Người đặt')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Điện thoại')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('email')
                            ->label('Email đội trưởng')
                            ->email()
                            ->maxLength(255)
                            ->helperText('Có email thì đội trưởng nhận thông báo khi đơn đổi trạng thái.'),
                        // Sau khi tạo, đổi trạng thái bằng nút "Đổi trạng thái" để có mốc tiến độ cho khách.
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options(OrderStatus::class)
                            ->default(OrderStatus::Draft)
                            ->required()
                            ->visibleOn('create'),
                        Select::make('print_mode')
                            ->label('Kiểu in')
                            ->options(PrintMode::class)
                            ->default(PrintMode::NameNumber)
                            ->helperText('Size luôn cần để may; tên chỉ bắt buộc khi in tên.')
                            ->required(),
                        ToggleButtons::make('print_color')
                            ->label('Màu chữ in')
                            ->options(PrintColor::class)
                            ->default(PrintColor::White)
                            ->grouped()
                            ->required(),
                        DatePicker::make('due_date')
                            ->label('Hẹn giao'),
                        Textarea::make('factory_note')
                            ->label('Ghi chú cho xưởng')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Logo & mẫu')
                    ->columnSpan(1)
                    ->schema([
                        FileUpload::make('logo_path')
                            ->label('Logo đội')
                            ->image()
                            ->disk('public')
                            ->directory('logos')
                            ->maxSize(4096),
                        FileUpload::make('design_path')
                            ->label('Mẫu đã chốt với khách')
                            ->helperText('Dùng khi khách chốt mẫu qua Zalo, không chọn mẫu trên web. Đội trưởng sẽ thấy ảnh này.')
                            ->image()
                            ->disk('public')
                            ->directory('designs')
                            ->maxSize(8192),
                    ]),
                Section::make('Tiền')
                    ->description('Đã thoả thuận giá với khách thì nhập Đơn giá trước: khi đội trưởng chốt danh sách, tổng tiền tính theo đơn giá này. Để trống thì tính theo bảng giá.')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('qty')
                            ->label('Số bộ')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        self::money('unit_price', 'Đơn giá'),
                        self::money('total', 'Tổng tiền'),
                        self::money('deposit', 'Tiền cọc'),
                    ]),
            ]);
    }

    private static function money(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue(0)
            ->suffix('đ');
    }
}
