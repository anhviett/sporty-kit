<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Enums\AdminRole;
use App\Filament\Resources\Roles\Concerns\SyncsRolePermissions;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Role;

class EditRole extends EditRecord
{
    use SyncsRolePermissions;

    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Vai trò mặc định được seeder và code tham chiếu theo tên, không cho xoá.
            DeleteAction::make()
                ->hidden(fn (Role $record): bool => AdminRole::tryFrom($record->name) !== null),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $role = $this->getRecord();

        if (! $role instanceof Role) {
            return $data;
        }

        $data['permission_groups'] = $role->permissions
            ->pluck('name')
            ->groupBy(fn (string $permission): string => explode('.', $permission, 2)[0])
            ->map(fn ($permissions): array => $permissions->values()->all())
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pullPermissionGroups($data);
    }

    protected function afterSave(): void
    {
        $this->syncSelectedPermissions();
    }
}
