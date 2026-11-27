<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\AdminRole;
use App\Enums\PermissionResource;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        TextInput::make('name')
                            ->label('Mã vai trò')
                            ->helperText('Viết liền không dấu, vd "ke_toan". Vai trò mặc định không đổi tên được.')
                            ->required()
                            ->alphaDash()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (?Role $record): bool => $record !== null && AdminRole::tryFrom($record->name) !== null),
                    ]),
                Section::make('Quyền')
                    ->description(fn (?Role $record): string => $record?->name === AdminRole::SuperAdmin->value
                        ? 'Vai trò này luôn có toàn quyền, các ô bên dưới không có tác dụng.'
                        : 'Tích các thao tác vai trò này được làm.')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2, 'xl' => 3])
                            ->schema(array_map(
                                fn (PermissionResource $resource): CheckboxList => CheckboxList::make('permission_groups.'.$resource->value)
                                    ->label($resource->label())
                                    ->options(array_combine(
                                        $resource->permissions(),
                                        array_map(fn (string $action): string => PermissionResource::ACTION_LABELS[$action] ?? $action, $resource->actions()),
                                    ))
                                    ->bulkToggleable(),
                                PermissionResource::cases(),
                            )),
                    ]),
            ]);
    }
}
