<?php

namespace App\Policies;

use App\Enums\PermissionResource;

class TemplatePolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Template;
    }
}
