<?php

namespace Modules\Order\Actions;

use App\Support\BusinessEventLogger;
use Illuminate\Support\Facades\DB;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\InvalidOrderStateException;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\Product\Services\ProductCatalogService;

class CancelOrderAction
{
    public function __construct(
        private BusinessEventLogger $events,
        private ProductCatalogService $catalog,
    ) {}

    public function handle(Order $order): Order
    {
        $cancelled = false;

        $order = DB::transaction(function () use ($order, &$cancelled): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === OrderStatus::Cancelled) {
                return $lockedOrder;
            }

            if ($lockedOrder->delivery_status === OrderDeliveryStatus::Delivered) {
                throw InvalidOrderStateException::cannotCancel($lockedOrder);
            }

            // Checkout reserves one unit per order. Lock the product while
            // returning it so cancellation cannot race another checkout.
            Product::query()
                ->whereKey($lockedOrder->product_id)
                ->lockForUpdate()
                ->firstOrFail()
                ->increment('stock');

            $this->catalog->forgetList();

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
            ]);

            $cancelled = true;

            return $lockedOrder->refresh();
        });

        if ($cancelled) {
            $this->events->log('order.cancelled', [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'status' => $order->status->value,
            ]);
        }

        return $order;
    }
}
