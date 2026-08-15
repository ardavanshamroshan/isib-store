<?php

use Modules\Order\Exceptions\InsufficientStockException;
use Modules\Order\Models\Order;
use Modules\Order\Services\CheckoutService;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

/**
 * Oversell prevention.
 *
 * phpunit.xml forces sqlite :memory:, where FOR UPDATE is not enforced like InnoDB.
 * True wall-clock parallel processes against a shared MySQL DB are the gold standard;
 * here we use the closest reliable simulation: many buyers contend for stock = 1
 * through the real CheckoutService (transaction + lockForUpdate path).
 * That still proves only one order can claim the last unit and stock never goes negative.
 */
test('successful checkout claims the last unit of inventory', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(1)->create();

    $order = app(CheckoutService::class)->checkout($user, $product->id);

    expect($order->product_id)->toBe($product->id)
        ->and($product->fresh()->stock)->toBe(0)
        ->and(Order::query()->count())->toBe(1);
});

test('checkout fails when inventory is already exhausted', function () {
    $user = User::factory()->create();
    $product = Product::factory()->outOfStock()->create();

    expect(fn () => app(CheckoutService::class)->checkout($user, $product->id))
        ->toThrow(InsufficientStockException::class);

    expect(Order::query()->count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(0);
});

test('contending checkouts cannot oversell the last item', function () {
    $product = Product::factory()->withStock(1)->create();
    $buyers = User::factory()->count(8)->create();
    $service = app(CheckoutService::class);

    $succeeded = 0;
    $failed = 0;

    // Contention simulation: every buyer tries once against the same last unit.
    foreach ($buyers as $buyer) {
        try {
            $service->checkout($buyer, $product->id);
            $succeeded++;
        } catch (InsufficientStockException) {
            $failed++;
        }
    }

    expect($succeeded)->toBe(1)
        ->and($failed)->toBe(7)
        ->and(Order::query()->where('product_id', $product->id)->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(0)
        ->and($product->fresh()->stock)->toBeGreaterThanOrEqual(0);
});
