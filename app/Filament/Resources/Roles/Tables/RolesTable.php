<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Enums\AdminRole;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['permissions', 'users']))
            ->columns([
                TextColumn::make('name')
                    ->label('Vai trò')
                    ->formatStateUsing(fn (string $state): string => AdminRole::tryFrom($state)?->label() ?? $state)
                    ->description(fn (Role $record): string => $record->name)
                    ->searchable(),
                TextColumn::make('permissions_count')
                    ->label('Số quyền')
                    ->formatStateUsing(fn (int $state, Role $record): string => $record->name === AdminRole::SuperAdmin->value ? 'Toàn quyền' : (string) $state),
                TextColumn::make('users_count')
                    ->label('Số tài khoản'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => AdminRole::tryFrom($record->name) !== null),
            ]);
    }
}
