<?php

namespace App\Policies;

use App\Enums\PermissionResource;

class CustomerPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Customer;
    }
}
