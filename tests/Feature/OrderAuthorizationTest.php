<?php

use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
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
    $order = Order::factory()->for($owner)->create();

    $this->actingAs($admin)
        ->postJson(route('api.orders.cancel', $order))
        ->assertSuccessful()
        ->assertJsonPath('data.status', OrderStatus::Cancelled->value);

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled);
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
