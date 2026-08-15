<?php

namespace Modules\Order\Services;

use Illuminate\Support\Facades\DB;
use Modules\Order\Actions\CreateOrderAction;
use Modules\Order\Exceptions\InsufficientStockException;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\User\Models\User;
use Throwable;

class CheckoutService
{
    public function __construct(
        private CreateOrderAction $createOrder,
    ) {}

    /**
     * Reserve one unit of inventory and create a pending order.
     *
     * Keeps product load, stock check, and decrement in one place so
     * locking, idempotency short-circuit, and payment can plug in later
     * without reshaping this orchestration.
     *
     * @throws InsufficientStockException
     * @throws Throwable
     */
    public function checkout(
        User $user,
        int $productId,
        ?string $idempotencyKey = null,
    ): Order {
        // Transaction protects order creation + stock decrease consistency.
        return DB::transaction(function () use ($user, $productId, $idempotencyKey): Order {
            $product = $this->findProduct($productId);

            $this->ensureStockIsAvailable($product);

            $order = $this->createOrder->handle(
                user: $user,
                product: $product,
                idempotencyKey: $idempotencyKey,
            );

            $this->decreaseStock($product);

            return $order->load(['product', 'user']);
        });
    }

    private function findProduct(int $productId): Product
    {
        // Plain find for now — switch to lockForUpdate when adding concurrency control.
        return Product::query()->findOrFail($productId);
    }

    /**
     * @throws InsufficientStockException
     */
    private function ensureStockIsAvailable(Product $product): void
    {
        if ($product->stock < 1) {
            throw InsufficientStockException::forProduct($product);
        }
    }

    private function decreaseStock(Product $product): void
    {
        $product->decrement('stock');
    }
}
