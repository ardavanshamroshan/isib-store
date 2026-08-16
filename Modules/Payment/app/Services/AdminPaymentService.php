<?php

namespace Modules\Payment\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Payment\Models\Payment;

class AdminPaymentService
{
    /**
     * @return LengthAwarePaginator<int, Payment>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Payment::query()
            ->with(['order.user', 'order.product'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForAdmin(int $paymentId): Payment
    {
        return Payment::query()
            ->with(['order.user', 'order.product'])
            ->findOrFail($paymentId);
    }

    public function count(): int
    {
        return Payment::query()->count();
    }
}
