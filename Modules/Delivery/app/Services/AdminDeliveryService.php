<?php

namespace Modules\Delivery\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Models\Order;

class AdminDeliveryService
{
    /**
     * @return LengthAwarePaginator<int, DeliveryAttempt>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return DeliveryAttempt::query()
            ->with(['order.user', 'order.product'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForAdmin(int $deliveryAttemptId): DeliveryAttempt
    {
        return DeliveryAttempt::query()
            ->with(['order.user', 'order.product'])
            ->findOrFail($deliveryAttemptId);
    }

    public function count(): int
    {
        return DeliveryAttempt::query()->count();
    }

    /**
     * Orders whose delivery permanently failed after retries.
     */
    public function failedCount(): int
    {
        return Order::query()
            ->where('delivery_status', OrderDeliveryStatus::Failed)
            ->count();
    }
}
