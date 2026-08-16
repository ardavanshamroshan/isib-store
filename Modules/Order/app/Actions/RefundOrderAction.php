<?php

namespace Modules\Order\Actions;

use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Models\Order;

class RefundOrderAction
{
    public function handle(Order $order): Order
    {
        if ($order->payment_status === OrderPaymentStatus::Refunded) {
            return $order;
        }

        $order->update([
            'payment_status' => OrderPaymentStatus::Refunded,
        ]);

        return $order->refresh();
    }
}
