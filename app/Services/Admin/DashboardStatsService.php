<?php

namespace App\Services\Admin;

use Modules\Delivery\Services\AdminDeliveryService;
use Modules\Order\Services\AdminOrderService;

class DashboardStatsService
{
    public function __construct(
        private AdminOrderService $orders,
        private AdminDeliveryService $deliveries,
    ) {}

    /**
     * Minimal ops snapshot for the admin home — keep the panel light.
     *
     * @return array{total_orders: int, pending_orders: int, failed_deliveries: int}
     */
    public function summary(): array
    {
        return [
            'total_orders' => $this->orders->count(),
            'pending_orders' => $this->orders->pendingCount(),
            'failed_deliveries' => $this->deliveries->failedCount(),
        ];
    }
}
