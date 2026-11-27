<?php

namespace App\Enums;

/**
 * Danh mục quyền của trang quản trị. Mỗi case là một nhóm dữ liệu,
 * quyền có dạng "{nhóm}.{hành động}", vd "order.update".
 * Policy trong app/Policies và RolePermissionSeeder đều đọc từ đây.
 */
enum PermissionResource: string
{
    case User = 'user';
    case Role = 'role';
    case Order = 'order';
    case Payment = 'payment';
    case RosterImport = 'roster_import';
    case Customer = 'customer';
    case Team = 'team';
    case Sport = 'sport';
    case Template = 'template';
    case Fabric = 'fabric';

    /** Hành động CRUD dùng chung cho mọi nhóm. */
    public const array CRUD_ACTIONS = ['view_any', 'view', 'create', 'update', 'delete'];

    /** Nhãn tiếng Việt cho từng hành động (hiện ở màn hình phân quyền). */
    public const array ACTION_LABELS = [
        'view_any' => 'Xem danh sách',
        'view' => 'Xem chi tiết',
        'create' => 'Tạo mới',
        'update' => 'Sửa',
        'delete' => 'Xoá',
        'change_status' => 'Đổi trạng thái',
        'confirm' => 'Xác nhận',
    ];

    public function label(): string
    {
        return match ($this) {
            self::User => 'Tài khoản',
            self::Role => 'Vai trò',
            self::Order => 'Đơn hàng',
            self::Payment => 'Thanh toán',
            self::RosterImport => 'Lượt nhập danh sách',
            self::Customer => 'Khách hàng',
            self::Team => 'Đội',
            self::Sport => 'Môn thể thao',
            self::Template => 'Mẫu áo',
            self::Fabric => 'Chất vải',
        };
    }

    /**
     * Hành động của nhóm: CRUD và vài quyền nghiệp vụ riêng.
     *
     * @return list<string>
     */
    public function actions(): array
    {
        return match ($this) {
            self::Order => [...self::CRUD_ACTIONS, 'change_status'],
            self::Payment => [...self::CRUD_ACTIONS, 'confirm'],
            self::RosterImport => ['view_any', 'view', 'delete'],
            default => self::CRUD_ACTIONS,
        };
    }

    public function permission(string $action): string
    {
        return $this->value.'.'.$action;
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return array_map($this->permission(...), $this->actions());
    }

    /** @return list<string> */
    public static function allPermissions(): array
    {
        return array_merge(...array_map(fn (self $resource): array => $resource->permissions(), self::cases()));
    }

    /** "order.update" → "Đơn hàng · Sửa". */
    public static function describe(string $permission): string
    {
        [$resource, $action] = array_pad(explode('.', $permission, 2), 2, '');

        $group = self::tryFrom($resource)?->label() ?? $resource;

        return $group.' · '.(self::ACTION_LABELS[$action] ?? $action);
    }
}
