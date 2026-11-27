<?php

namespace App\Policies;

use App\Enums\PermissionResource;

class SportPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Sport;
    }
}
