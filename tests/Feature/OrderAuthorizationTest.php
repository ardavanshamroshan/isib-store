<?php

use Modules\Order\Enums\OrderDeliveryStatus;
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

test('customer cannot cancel an order', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->for($customer)->create();

    $this->actingAs($customer)
        ->postJson(route('api.orders.cancel', $order))
        ->assertForbidden();

    expect($order->fresh()->status)->not->toBe(OrderStatus::Cancelled);
});

test('admin can cancel any order', function () {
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

    // Cancellation is idempotent: a retry must not restore inventory twice.
    $this->actingAs($admin)
        ->postJson(route('api.orders.cancel', $order))
        ->assertSuccessful();

    expect($product->fresh()->stock)->toBe(4);
});

test('customer cannot refund an order', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->for($customer)->create([
        'payment_status' => OrderPaymentStatus::Paid,
    ]);

    $this->actingAs($customer)
        ->postJson(route('api.orders.refund', $order))
        ->assertForbidden();

    expect($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid);
});

test('admin can refund any order', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->for($owner)->create([
        'payment_status' => OrderPaymentStatus::Paid,
    ]);

    $this->actingAs($admin)
        ->postJson(route('api.orders.refund', $order))
        ->assertSuccessful()
        ->assertJsonPath('data.payment_status', OrderPaymentStatus::Refunded->value);

    expect($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Refunded);
});

test('admin cannot refund an order that has not been paid', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->create([
        'payment_status' => OrderPaymentStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->postJson(route('api.orders.refund', $order))
        ->assertUnprocessable()
        ->assertJsonPath(
            'message',
            "Order [{$order->id}] can only be refunded after a successful payment.",
        );

    expect($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Pending);
});

test('admin cannot cancel a delivered order or restore its stock', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->withStock(3)->create();
    $order = Order::factory()->for($product)->create([
        'status' => OrderStatus::Completed,
        'delivery_status' => OrderDeliveryStatus::Delivered,
    ]);

    $this->actingAs($admin)
        ->postJson(route('api.orders.cancel', $order))
        ->assertUnprocessable()
        ->assertJsonPath(
            'message',
            "Order [{$order->id}] cannot be cancelled after delivery.",
        );

    expect($order->fresh()->status)->toBe(OrderStatus::Completed)
        ->and($product->fresh()->stock)->toBe(3);
});

test('guest cannot view orders', function () {
    $order = Order::factory()->create();

    $this->getJson(route('api.orders.show', $order))
        ->assertUnauthorized();
});

test('customers list only their own orders on the orders index', function () {
    $customer = User::factory()->create();
    $own = Order::factory()->for($customer)->create();
    $other = Order::factory()->create();

    $ids = collect($this->actingAs($customer)
        ->getJson(route('api.orders.index'))
        ->assertOk()
        ->json('data'))->pluck('id');

    expect($ids)->toContain($own->id)
        ->and($ids)->not->toContain($other->id);
});

test('admins list every order on the orders index', function () {
    $admin = User::factory()->admin()->create();
    $first = Order::factory()->create();
    $second = Order::factory()->create();

    $ids = collect($this->actingAs($admin)
        ->getJson(route('api.orders.index'))
        ->assertOk()
        ->json('data'))->pluck('id');

    expect($ids)->toContain($first->id)
        ->and($ids)->toContain($second->id);
});
