<?php

namespace App\Policies;

use App\Enums\PermissionResource;

class TeamPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Team;
    }
}
