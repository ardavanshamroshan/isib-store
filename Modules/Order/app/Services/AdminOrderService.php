<?php

namespace Modules\Order\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

class AdminOrderService
{
    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with(['user', 'product'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForAdmin(int $orderId): Order
    {
        return Order::query()
            ->with(['user', 'product', 'payments', 'deliveryAttempts'])
            ->findOrFail($orderId);
    }

    public function count(): int
    {
        return Order::query()->count();
    }

    public function pendingCount(): int
    {
        return Order::query()
            ->where('status', OrderStatus::Pending)
            ->count();
    }
}
