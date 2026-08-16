<?php

namespace Modules\Order\Actions;

use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

class CancelOrderAction
{
    public function handle(Order $order): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            return $order;
        }

        $order->update([
            'status' => OrderStatus::Cancelled,
        ]);

        return $order->refresh();
    }
}
