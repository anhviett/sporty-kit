<?php

namespace App\Policies;

use App\Enums\PermissionResource;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy extends ResourcePolicy
{
    protected function resource(): PermissionResource
    {
        return PermissionResource::Payment;
    }

    /** Xác nhận đã nhận tiền cho khoản đang chờ. */
    public function confirm(User $user, Payment $payment): bool
    {
        return $this->allows($user, 'confirm');
    }
}
