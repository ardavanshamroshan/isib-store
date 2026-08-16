<?php

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

beforeEach(function () {
    // Tiny ceilings so tests stay fast; production limits live in AppServiceProvider.
    RateLimiter::for('checkout', function (Request $request) {
        return Limit::perMinute(2)->by(
            (string) ($request->user()?->getAuthIdentifier() ?: $request->ip())
        );
    });

    RateLimiter::for('payment-webhook', function (Request $request) {
        return Limit::perMinute(2)->by($request->ip());
    });

    config(['services.payment_webhook.secret' => 'test-webhook-secret']);
});

test('checkout returns 429 after the per-user rate limit is exceeded', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(10)->create();

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'rate-limit-checkout-1',
        ])
        ->assertCreated();

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'rate-limit-checkout-2',
        ])
        ->assertCreated();

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'rate-limit-checkout-3',
        ])
        ->assertTooManyRequests();
});

test('payment webhook returns 429 after the per-ip rate limit is exceeded', function () {
    Bus::fake();

    $payload = json_encode([
        'order_id' => 1,
        'transaction_id' => 'txn_rate_limit',
        'status' => 'succeeded',
    ], JSON_THROW_ON_ERROR);

    // Invalid signatures still count — throttle runs before HMAC verify.
    $this->postJson('/api/v1/webhooks/payment', json_decode($payload, true), [
        'X-Signature' => 'bad-signature-1',
    ])->assertUnauthorized();

    $this->postJson('/api/v1/webhooks/payment', json_decode($payload, true), [
        'X-Signature' => 'bad-signature-2',
    ])->assertUnauthorized();

    $this->postJson('/api/v1/webhooks/payment', json_decode($payload, true), [
        'X-Signature' => 'bad-signature-3',
    ])->assertTooManyRequests();
});
