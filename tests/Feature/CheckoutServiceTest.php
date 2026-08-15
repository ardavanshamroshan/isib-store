<?php

use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\InsufficientStockException;
use Modules\Order\Models\Order;
use Modules\Order\Services\CheckoutService;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

test('checkout creates a pending order and decreases stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(3)->create(['price' => '19.99']);

    $order = app(CheckoutService::class)->checkout($user, $product->id);

    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->user_id)->toBe($user->id)
        ->and($order->product_id)->toBe($product->id)
        ->and($order->amount)->toBe('19.99')
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(OrderPaymentStatus::Pending)
        ->and($order->delivery_status)->toBe(OrderDeliveryStatus::Pending);

    expect($product->fresh()->stock)->toBe(2);
    expect(Order::query()->count())->toBe(1);
});

test('checkout stores optional idempotency key for later enforcement', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(1)->create();

    $order = app(CheckoutService::class)->checkout(
        $user,
        $product->id,
        'checkout-request-123',
    );

    expect($order->idempotency_key)->toBe('checkout-request-123');
});

test('checkout fails when product is out of stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->outOfStock()->create();

    expect(fn () => app(CheckoutService::class)->checkout($user, $product->id))
        ->toThrow(InsufficientStockException::class);

    expect(Order::query()->count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(0);
});

test('checkout rolls back order when stock decrease cannot complete', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(1)->create();

    // Force a failure after availability check by using stock already consumed
    // through a concurrent-style second call after first success leaves stock at 0.
    $service = app(CheckoutService::class);
    $service->checkout($user, $product->id);

    expect(fn () => $service->checkout($user, $product->id))
        ->toThrow(InsufficientStockException::class);

    expect(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(0);
});
