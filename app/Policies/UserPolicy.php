<?php

namespace App\Policies;

use App\Enums\PermissionResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class UserPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::User;
    }

    /**
     * Chỉ super admin được sửa super admin khác (Gate::before đã cho super admin qua),
     * tránh việc người có quyền "user.update" đổi mật khẩu của super admin để chiếm quyền.
     */
    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && ! $this->isSuperAdmin($record);
    }

    public function delete(User $user, Model $record): bool
    {
        return parent::delete($user, $record) && ! $this->isSuperAdmin($record) && ! $record->is($user);
    }

    private function isSuperAdmin(Model $record): bool
    {
        return $record instanceof User && $record->isSuperAdmin();
    }
}
