<?php

use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

test('same idempotency key returns the same order without decreasing stock twice', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(5)->create();
    $headers = ['Idempotency-Key' => 'test-key-123'];
    $payload = ['product_id' => $product->id];

    $first = $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', $payload, $headers)
        ->assertCreated();

    $second = $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', $payload, $headers)
        ->assertOk();

    expect($second->json('data.id'))->toBe($first->json('data.id'))
        ->and(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(4);
});

test('same idempotency key with a different product returns 409 conflict', function () {
    $user = User::factory()->create();
    $productA = Product::factory()->withStock(2)->create();
    $productB = Product::factory()->withStock(2)->create();
    $headers = ['Idempotency-Key' => 'test-key-123'];

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', ['product_id' => $productA->id], $headers)
        ->assertCreated();

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', ['product_id' => $productB->id], $headers)
        ->assertStatus(409);

    expect(Order::query()->count())->toBe(1)
        ->and($productA->fresh()->stock)->toBe(1)
        ->and($productB->fresh()->stock)->toBe(2);
});
