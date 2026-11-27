<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Liên hệ')
                    ->description('Số điện thoại chỉ để liên hệ, không dùng để nhận diện khách.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')
                            ->label('Tên')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Điện thoại')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('zalo')
                            ->label('Zalo')
                            ->maxLength(50),
                    ]),
            ]);
    }
}
