<?php

namespace App\Policies;

use App\Enums\PermissionResource;

class RosterImportPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::RosterImport;
    }
}
