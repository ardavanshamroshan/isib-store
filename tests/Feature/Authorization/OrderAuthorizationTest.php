<?php

use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

test('customer can view their own order', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->for($customer)->create();

    $this->actingAs($customer)
        ->getJson(route('api.orders.show', $order))
        ->assertSuccessful()
        ->assertJsonPath('data.id', $order->id);
});

test('customer cannot view another customers order', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $order = Order::factory()->for($owner)->create();

    $this->actingAs($stranger)
        ->getJson(route('api.orders.show', $order))
        ->assertForbidden();
});

test('admin can view any order', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->for($owner)->create();

    $this->actingAs($admin)
        ->getJson(route('api.orders.show', $order))
        ->assertSuccessful()
        ->assertJsonPath('data.id', $order->id);
});

test('admin can cancel an undelivered order', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->withStock(3)->create();
    $order = Order::factory()->for($owner)->for($product)->create();

    $this->actingAs($admin)
        ->postJson(route('api.orders.cancel', $order))
        ->assertSuccessful()
        ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($product->fresh()->stock)->toBe(4);
});

test('admin can refund a paid order', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->for($owner)->paid()->create();

    $this->actingAs($admin)
        ->postJson(route('api.orders.refund', $order))
        ->assertSuccessful()
        ->assertJsonPath('data.payment_status', OrderPaymentStatus::Refunded->value);

    expect($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Refunded);
});

test('customer cannot cancel or refund an order', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->for($customer)->paid()->create();

    $this->actingAs($customer)
        ->postJson(route('api.orders.cancel', $order))
        ->assertForbidden();

    $this->actingAs($customer)
        ->postJson(route('api.orders.refund', $order))
        ->assertForbidden();

    expect($order->fresh()->status)->not->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid);
});
