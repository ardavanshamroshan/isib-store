<?php

namespace Modules\Order\Actions;

use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

class CreateOrderAction
{
    public function handle(
        User $user,
        Product $product,
        ?string $idempotencyKey = null,
    ): Order {
        return Order::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            // Snapshot current catalog price onto the order.
            'amount' => $product->price,
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'delivery_status' => OrderDeliveryStatus::Pending,
            // Stored to enforce uniqueness.
            'idempotency_key' => $idempotencyKey,
        ]);
    }
}
