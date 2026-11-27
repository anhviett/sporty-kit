<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Enums\PermissionResource;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Tạo toàn bộ quyền trong PermissionResource và các vai trò mặc định.
 * Chạy lại an toàn: chỉ thêm quyền còn thiếu, vai trò mặc định được đặt lại đúng bộ quyền gốc.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionResource::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (AdminRole::cases() as $adminRole) {
            Role::findOrCreate($adminRole->value, 'web')
                ->syncPermissions($adminRole->defaultPermissions());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
