<?php

use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Payment\Enums\PaymentStatus;
use Modules\Payment\Models\Payment;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

test('user model lives in the User module', function () {
    $user = User::factory()->create();

    expect($user)->toBeInstanceOf(User::class)
        ->and(User::class)->toBe('Modules\User\Models\User');
});

test('factories create domain models with enum casts', function () {
    $product = Product::factory()->withStock(5)->create();
    $order = Order::factory()->for($product)->create();
    $payment = Payment::factory()->for($order)->succeeded()->create();
    $attempt = DeliveryAttempt::factory()->for($order)->failed()->create([
        'attempt_number' => 1,
    ]);

    expect($product->stock)->toBe(5)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(OrderPaymentStatus::Pending)
        ->and($order->delivery_status)->toBe(OrderDeliveryStatus::Pending)
        ->and($payment->status)->toBe(PaymentStatus::Succeeded)
        ->and($payment->gateway_response)->toBeArray()
        ->and($attempt->status)->toBe(DeliveryAttemptStatus::Failed)
        ->and($attempt->error_message)->not->toBeNull();
});

test('order relationships resolve correctly', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    $order = Order::factory()->for($user)->for($product)->create();
    $payment = Payment::factory()->for($order)->create();
    $attempt = DeliveryAttempt::factory()->for($order)->create([
        'attempt_number' => 1,
    ]);

    expect($order->user->is($user))->toBeTrue()
        ->and($order->product->is($product))->toBeTrue()
        ->and($order->payments->contains($payment))->toBeTrue()
        ->and($order->deliveryAttempts->contains($attempt))->toBeTrue()
        ->and($user->orders->contains($order))->toBeTrue()
        ->and($product->orders->contains($order))->toBeTrue()
        ->and($payment->order->is($order))->toBeTrue()
        ->and($attempt->order->is($order))->toBeTrue();
});

test('product factory out of stock state works', function () {
    $product = Product::factory()->outOfStock()->create();

    expect($product->stock)->toBe(0);
});
