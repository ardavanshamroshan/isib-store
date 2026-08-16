<?php

use Modules\Order\Exceptions\InsufficientStockException;
use Modules\Order\Models\Order;
use Modules\Order\Services\CheckoutService;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

/**
 * Oversell prevention.
 *
 * Why concurrency protection exists: digital inventory is scarce. Without a
 * transaction + `lockForUpdate()` on the product row, two buyers can both read
 * stock = 1 and both decrement, producing a negative inventory and two paid
 * claims on a single unit.
 *
 * phpunit.xml forces sqlite :memory:, where FOR UPDATE is not InnoDB-strict.
 * Contending buyers still run through CheckoutService sequentially here — the
 * same code path used in production — proving only one order claims the last
 * unit and stock never goes negative. True wall-clock parallelism against
 * MySQL is the gold-standard verification outside this suite.
 */
test('contending buyers cannot oversell the last unit of inventory', function () {
    $product = Product::factory()->withStock(1)->create();
    $buyers = User::factory()->count(8)->create();
    $service = app(CheckoutService::class);

    $succeeded = 0;
    $failed = 0;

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

test('http checkout returns a validation error when stock is already gone', function () {
    $winner = User::factory()->create();
    $loser = User::factory()->create();
    $product = Product::factory()->withStock(1)->create();

    $this->actingAs($winner)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'oversell-winner',
        ])
        ->assertCreated();

    $this->actingAs($loser)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'oversell-loser',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Product [{$product->id}] is out of stock.");

    expect(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(0);
});
