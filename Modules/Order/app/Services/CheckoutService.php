<?php

namespace Modules\Order\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Order\Actions\CreateOrderAction;
use Modules\Order\Exceptions\IdempotencyConflictException;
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
     * @throws InsufficientStockException
     * @throws IdempotencyConflictException
     * @throws Throwable
     */
    public function checkout(
        User $user,
        int $productId,
        ?string $idempotencyKey = null,
    ): Order {
        // Idempotency: retries must not create a second order.
        if ($order = $this->findIdempotentOrder($idempotencyKey, $user, $productId)) {
            return $order;
        }

        try {
            // Transaction + row lock keep order + stock decrease atomic.
            return DB::transaction(function () use ($user, $productId, $idempotencyKey): Order {
                // Re-check before touching stock; unique index remains the final guard.
                if ($order = $this->findIdempotentOrder($idempotencyKey, $user, $productId)) {
                    return $order;
                }

                $product = $this->lockProduct($productId);
                $this->ensureInStock($product);

                $order = $this->createOrder->handle($user, $product, $idempotencyKey);
                $product->decrement('stock');

                return $order;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // DB unique won the race — return the winner's order.
            return $this->findIdempotentOrder($idempotencyKey, $user, $productId)
                ?? throw $exception;
        }
    }

    /**
     * @throws IdempotencyConflictException
     */
    private function findIdempotentOrder(
        ?string $idempotencyKey,
        User $user,
        int $productId,
    ): ?Order {
        if ($idempotencyKey === null) {
            return null;
        }

        $order = Order::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($order === null) {
            return null;
        }

        // Ownership → Policy (403). Payload mismatch → idempotency conflict (409).
        Gate::forUser($user)->authorize('view', $order);

        if ($order->product_id !== $productId) {
            throw IdempotencyConflictException::mismatchedPayload($idempotencyKey);
        }

        return $order;
    }

    private function lockProduct(int $productId): Product
    {
        // lockForUpdate: serialize last-item races; correctness > throughput.
        return Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
    }

    /**
     * @throws InsufficientStockException
     */
    private function ensureInStock(Product $product): void
    {
        // Check only after the row lock.
        if ($product->stock < 1) {
            throw InsufficientStockException::forProduct($product);
        }
    }
}
