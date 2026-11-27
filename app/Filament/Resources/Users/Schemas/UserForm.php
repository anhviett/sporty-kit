<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\AdminRole;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin đăng nhập')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Họ tên')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Mật khẩu')
                            ->password()
                            ->revealable()
                            ->required(fn (Page $livewire): bool => $livewire instanceof CreateRecord)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (Page $livewire): ?string => $livewire instanceof CreateRecord ? null : 'Để trống nếu không đổi mật khẩu.')
                            ->maxLength(255),
                    ]),
                Section::make('Vai trò')
                    ->description('Tài khoản không có vai trò nào sẽ không vào được trang quản trị.')
                    ->schema([
                        CheckboxList::make('roles')
                            ->hiddenLabel()
                            ->relationship(
                                'roles',
                                'name',
                                // Chỉ super admin mới được cấp vai trò super admin.
                                modifyQueryUsing: fn (Builder $query): Builder => self::currentUserIsSuperAdmin()
                                    ? $query
                                    : $query->where('name', '!=', AdminRole::SuperAdmin->value),
                            )
                            ->getOptionLabelFromRecordUsing(fn ($record): string => AdminRole::tryFrom($record->name)?->label() ?? $record->name)
                            ->columns(3),
                    ]),
            ]);
    }

    private static function currentUserIsSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->isSuperAdmin();
    }
}
