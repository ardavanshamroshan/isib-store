<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Order\Exceptions\IdempotencyConflictException;
use Modules\Order\Models\Order;
use Modules\Order\Services\CheckoutService;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

test('same idempotency key returns the original order without creating a second', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(5)->create();
    $service = app(CheckoutService::class);

    $first = $service->checkout($user, $product->id, 'checkout-request-123');
    $second = $service->checkout($user, $product->id, 'checkout-request-123');

    expect($second->id)->toBe($first->id)
        ->and(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(4);
});

test('unique database constraint protects concurrent duplicate keys', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(5)->create();

    // First insert wins; a second insert with the same key must hit the unique index.
    Order::factory()->for($user)->for($product)->create([
        'idempotency_key' => 'shared-key-abc',
    ]);

    expect(fn () => Order::factory()->for($user)->for($product)->create([
        'idempotency_key' => 'shared-key-abc',
    ]))->toThrow(UniqueConstraintViolationException::class);

    expect(Order::query()->where('idempotency_key', 'shared-key-abc')->count())->toBe(1);
});

test('reusing an idempotency key with a different product is a conflict', function () {
    $user = User::factory()->create();
    $productA = Product::factory()->withStock(2)->create();
    $productB = Product::factory()->withStock(2)->create();
    $service = app(CheckoutService::class);

    $service->checkout($user, $productA->id, 'same-key-different-body');

    expect(fn () => $service->checkout($user, $productB->id, 'same-key-different-body'))
        ->toThrow(IdempotencyConflictException::class);

    expect(Order::query()->count())->toBe(1);
});

test('reusing another users idempotency key is forbidden by OrderPolicy', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $product = Product::factory()->withStock(2)->create();

    app(CheckoutService::class)->checkout($owner, $product->id, 'owner-key');

    expect(fn () => app(CheckoutService::class)->checkout($intruder, $product->id, 'owner-key'))
        ->toThrow(AuthorizationException::class);

    expect(Order::query()->count())->toBe(1);
});

test('checkout endpoint is idempotent via Idempotency-Key header', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(3)->create();

    $payload = ['product_id' => $product->id];
    $headers = ['Idempotency-Key' => 'checkout-request-123'];

    $first = $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', $payload, $headers);

    $second = $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', $payload, $headers);

    $first->assertCreated()
        ->assertJsonPath('data.idempotency_key', 'checkout-request-123');

    $second->assertOk()
        ->assertJsonPath('data.id', $first->json('data.id'));

    expect(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(2);
});

test('checkout endpoint requires Idempotency-Key header', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(1)->create();

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', ['product_id' => $product->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['idempotency_key']);
});
