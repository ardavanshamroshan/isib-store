<?php

namespace Modules\Delivery\Policies;

use Modules\Delivery\Models\DeliveryAttempt;
use Modules\User\Models\User;

class DeliveryAttemptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, DeliveryAttempt $deliveryAttempt): bool
    {
        return $user->isAdmin();
    }
}
