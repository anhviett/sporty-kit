<?php

namespace App\Policies;

use App\Enums\PermissionResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy chung: mỗi phương thức ứng với một quyền "{nhóm}.{hành động}".
 * Lớp con chỉ cần khai báo nhóm quyền qua resource().
 */
abstract class ResourcePolicy
{
    abstract protected function resource(): PermissionResource;

    protected function allows(User $user, string $action): bool
    {
        return $user->checkPermissionTo($this->resource()->permission($action));
    }

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view_any');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'delete');
    }
}
