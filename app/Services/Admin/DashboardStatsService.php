<?php

namespace App\Services\Admin;

use Modules\Order\Services\AdminOrderService;
use Modules\Payment\Services\AdminPaymentService;
use Modules\Product\Services\AdminProductService;

class DashboardStatsService
{
    public function __construct(
        private AdminProductService $products,
        private AdminOrderService $orders,
        private AdminPaymentService $payments,
    ) {}

    /**
     * @return array{products: int, orders: int, payments: int, low_stock: int}
     */
    public function summary(): array
    {
        return [
            'products' => $this->products->count(),
            'orders' => $this->orders->count(),
            'payments' => $this->payments->count(),
            'low_stock' => $this->products->lowStockCount(),
        ];
    }
}
