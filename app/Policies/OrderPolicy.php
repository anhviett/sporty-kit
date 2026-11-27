<?php

namespace App\Policies;

use App\Enums\PermissionResource;
use App\Models\Order;
use App\Models\User;

class OrderPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Order;
    }

    /** Đổi trạng thái đơn và ghi mốc tiến độ cho khách xem. */
    public function changeStatus(User $user, Order $order): bool
    {
        return $this->allows($user, 'change_status');
    }
}
