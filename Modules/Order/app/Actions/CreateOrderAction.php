<?php

namespace Modules\Order\Actions;

use App\Support\BusinessEventLogger;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

class CreateOrderAction
{
    public function __construct(
        private BusinessEventLogger $events,
    ) {}

    public function handle(
        User $user,
        Product $product,
        ?string $idempotencyKey = null,
    ): Order {
        $order = Order::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'amount' => $product->price, // price snapshot at checkout
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'delivery_status' => OrderDeliveryStatus::Pending,
            // DB unique on this column is the final duplicate guard.
            'idempotency_key' => $idempotencyKey,
        ]);

        // Business trail only — never log credentials or payment secrets.
        $this->events->log('order.created', [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'product_id' => $order->product_id,
            'status' => $order->status->value,
        ]);

        return $order;
    }
}
