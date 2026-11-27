<?php

namespace App\Policies;

use App\Enums\PermissionResource;

class FabricPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Fabric;
    }
}
