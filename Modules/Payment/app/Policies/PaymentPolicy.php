<?php

namespace Modules\Payment\Policies;

use Modules\Payment\Models\Payment;
use Modules\User\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}
