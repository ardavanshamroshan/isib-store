<?php

namespace Modules\Order\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Exceptions\InvalidOrderStateException;
use Modules\Order\Models\Order;

class RefundOrderAction
{
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_status === OrderPaymentStatus::Refunded) {
                return $lockedOrder;
            }

            if ($lockedOrder->payment_status !== OrderPaymentStatus::Paid) {
                throw InvalidOrderStateException::cannotRefund($lockedOrder);
            }

            $lockedOrder->update([
                'payment_status' => OrderPaymentStatus::Refunded,
            ]);

            return $lockedOrder->refresh();
        });
    }
}
