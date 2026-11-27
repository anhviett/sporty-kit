<?php

namespace App\Filament\Resources\Roles\Concerns;

use Spatie\Permission\Models\Role;

/**
 * Form vai trò hiển thị quyền theo từng nhóm (permission_groups.{nhóm}).
 * Trait này gộp các nhóm lại và đồng bộ vào bảng quyền sau khi lưu.
 */
trait SyncsRolePermissions
{
    /** @var list<string> */
    protected array $selectedPermissions = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function pullPermissionGroups(array $data): array
    {
        $this->selectedPermissions = array_values(array_merge(...array_values(array_map(
            fn (mixed $group): array => is_array($group) ? $group : [],
            $data['permission_groups'] ?? [],
        ))));

        unset($data['permission_groups']);

        return $data;
    }

    protected function syncSelectedPermissions(): void
    {
        $role = $this->getRecord();

        if ($role instanceof Role) {
            // syncPermissions tự xoá cache quyền của spatie.
            $role->syncPermissions($this->selectedPermissions);
        }
    }
}
