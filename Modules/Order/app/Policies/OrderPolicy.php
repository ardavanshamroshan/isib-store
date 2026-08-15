<?php

namespace Modules\Order\Policies;

use Modules\Order\Models\Order;
use Modules\User\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Admins may view any order; customers may only access their own.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $user->id === $order->user_id;
    }
}
