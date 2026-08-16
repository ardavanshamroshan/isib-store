<?php

namespace Modules\Order\Policies;

use Modules\Order\Models\Order;
use Modules\User\Models\User;

class OrderPolicy
{
    /**
     * Admins may perform any order ability; other roles fall through to
     * the specific methods below (easy place to add support/agent later).
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Admin panel order index — customers have no list access.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Customer may only view their own orders.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }

    /**
     * Cancel is admin-only (customers denied unless before() allows).
     */
    public function cancel(User $user, Order $order): bool
    {
        return false;
    }

    /**
     * Refund is admin-only (customers denied unless before() allows).
     */
    public function refund(User $user, Order $order): bool
    {
        return false;
    }
}
