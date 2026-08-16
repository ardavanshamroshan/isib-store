<?php

use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

test('successful checkout creates a pending order and decreases stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(3)->create(['price' => '49.00']);

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'checkout-ok-1',
        ])
        ->assertCreated()
        ->assertJsonPath('data.user_id', $user->id)
        ->assertJsonPath('data.product_id', $product->id)
        ->assertJsonPath('data.amount', '49.00')
        ->assertJsonPath('data.status', OrderStatus::Pending->value)
        ->assertJsonPath('data.payment_status', OrderPaymentStatus::Pending->value)
        ->assertJsonPath('data.delivery_status', OrderDeliveryStatus::Pending->value);

    expect(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(2);
});

test('insufficient inventory rejects checkout without creating an order', function () {
    $user = User::factory()->create();
    $product = Product::factory()->outOfStock()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'checkout-empty-1',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Product [{$product->id}] is out of stock.");

    expect(Order::query()->count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(0);
});
