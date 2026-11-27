<?php

namespace App\Enums;

/**
 * Các vai trò mặc định, được tạo bởi RolePermissionSeeder.
 * Có thể thêm vai trò mới và chỉnh quyền trong trang quản trị (Hệ thống → Vai trò).
 */
enum AdminRole: string
{
    /** Toàn quyền, bỏ qua mọi kiểm tra (Gate::before trong AppServiceProvider). */
    case SuperAdmin = 'super_admin';

    /** Quản lý cửa hàng: mọi dữ liệu bán hàng và danh mục, không quản lý tài khoản và vai trò. */
    case Manager = 'manager';

    /** Nhân viên xử lý đơn: xem và cập nhật đơn, khách, thanh toán; chỉ xem danh mục. */
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Quản trị cao nhất',
            self::Manager => 'Quản lý',
            self::Staff => 'Nhân viên',
        };
    }

    /**
     * Quyền mặc định khi seed. SuperAdmin không cần quyền nào vì được bỏ qua kiểm tra.
     *
     * @return list<string>
     */
    public function defaultPermissions(): array
    {
        return match ($this) {
            self::SuperAdmin => [],
            self::Manager => array_values(array_filter(
                PermissionResource::allPermissions(),
                fn (string $permission): bool => ! str_starts_with($permission, 'user.') && ! str_starts_with($permission, 'role.'),
            )),
            self::Staff => [
                ...PermissionResource::Order->permissions(),
                ...array_diff(PermissionResource::Payment->permissions(), ['payment.delete']),
                'roster_import.view_any', 'roster_import.view',
                'customer.view_any', 'customer.view', 'customer.create', 'customer.update',
                'team.view_any', 'team.view', 'team.create', 'team.update',
                'sport.view_any', 'sport.view',
                'template.view_any', 'template.view',
                'fabric.view_any', 'fabric.view',
            ],
        };
    }
}
