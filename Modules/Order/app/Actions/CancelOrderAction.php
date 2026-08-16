<?php

namespace Modules\Order\Actions;

use App\Support\BusinessEventLogger;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

class CancelOrderAction
{
    public function __construct(
        private BusinessEventLogger $events,
    ) {}

    public function handle(Order $order): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            return $order;
        }

        $order->update([
            'status' => OrderStatus::Cancelled,
        ]);

        $order = $order->refresh();

        $this->events->log('order.cancelled', [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'status' => $order->status->value,
        ]);

        return $order;
    }
}
