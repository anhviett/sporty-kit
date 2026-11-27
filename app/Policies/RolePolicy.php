<?php

namespace App\Policies;

use App\Enums\PermissionResource;

class RolePolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Role;
    }
}
