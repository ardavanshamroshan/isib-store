<?php

use Illuminate\Support\Facades\Bus;
use Modules\Delivery\Jobs\DeliverOrderJob;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Payment\Enums\PaymentStatus;
use Modules\Payment\Models\Payment;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

beforeEach(function () {
    config(['services.payment_webhook.secret' => 'test-webhook-secret']);
});

function signWebhookPayload(string $payload): string
{
    return hash_hmac('sha256', $payload, (string) config('services.payment_webhook.secret'));
}

test('invalid webhook signature is rejected with 401', function () {
    Bus::fake();

    $order = Order::factory()->create();
    $payload = json_encode([
        'order_id' => $order->id,
        'transaction_id' => 'txn_invalid',
        'status' => 'succeeded',
    ], JSON_THROW_ON_ERROR);

    $this->postJson('/api/v1/webhooks/payment', json_decode($payload, true), [
        'X-Signature' => 'not-a-valid-signature',
    ])->assertUnauthorized();

    Bus::assertNotDispatched(DeliverOrderJob::class);
    expect(Payment::query()->count())->toBe(0);
});

test('missing webhook signature is rejected with 401', function () {
    $order = Order::factory()->create();

    $this->postJson('/api/v1/webhooks/payment', [
        'order_id' => $order->id,
        'transaction_id' => 'txn_missing_sig',
        'status' => 'succeeded',
    ])->assertUnauthorized();
});

test('valid webhook updates payment and dispatches delivery job', function () {
    Bus::fake();

    $user = User::factory()->create();
    $product = Product::factory()->withStock(1)->create();
    $order = Order::factory()->for($user)->for($product)->create();

    $payload = json_encode([
        'order_id' => $order->id,
        'transaction_id' => 'txn_ok_123',
        'status' => PaymentStatus::Succeeded->value,
    ], JSON_THROW_ON_ERROR);

    $this->call(
        'POST',
        '/api/v1/webhooks/payment',
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => signWebhookPayload($payload),
        ],
        content: $payload,
    )->assertOk()
        ->assertJsonPath('data.transaction_id', 'txn_ok_123')
        ->assertJsonPath('data.status', 'succeeded');

    $payment = Payment::query()->where('transaction_id', 'txn_ok_123')->first();

    expect($payment)->not->toBeNull()
        ->and($payment->status)->toBe(PaymentStatus::Succeeded)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Processing);

    Bus::assertDispatched(DeliverOrderJob::class, fn (DeliverOrderJob $job): bool => $job->orderId === $order->id);
});

test('duplicate succeeded webhook does not dispatch delivery twice', function () {
    Bus::fake();

    $order = Order::factory()->create();
    $payload = json_encode([
        'order_id' => $order->id,
        'transaction_id' => 'txn_dup',
        'status' => PaymentStatus::Succeeded->value,
    ], JSON_THROW_ON_ERROR);
    $headers = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_SIGNATURE' => signWebhookPayload($payload),
    ];

    $this->call('POST', '/api/v1/webhooks/payment', server: $headers, content: $payload)->assertOk();
    $this->call('POST', '/api/v1/webhooks/payment', server: $headers, content: $payload)->assertOk();

    Bus::assertDispatchedTimes(DeliverOrderJob::class, 1);
    expect(Payment::query()->where('transaction_id', 'txn_dup')->count())->toBe(1);
});

test('failed replay cannot regress a successful payment', function () {
    Bus::fake();

    $order = Order::factory()->create();
    $succeeded = json_encode([
        'order_id' => $order->id,
        'transaction_id' => 'txn_terminal',
        'status' => PaymentStatus::Succeeded->value,
    ], JSON_THROW_ON_ERROR);
    $failed = json_encode([
        'order_id' => $order->id,
        'transaction_id' => 'txn_terminal',
        'status' => PaymentStatus::Failed->value,
    ], JSON_THROW_ON_ERROR);

    foreach ([$succeeded, $failed] as $payload) {
        $this->call(
            'POST',
            '/api/v1/webhooks/payment',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_SIGNATURE' => signWebhookPayload($payload),
            ],
            content: $payload,
        )->assertOk();
    }

    expect(Payment::query()->where('transaction_id', 'txn_terminal')->sole()->status)
        ->toBe(PaymentStatus::Succeeded)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Processing);

    Bus::assertDispatchedTimes(DeliverOrderJob::class, 1);
});

test('later failed transaction cannot regress an already paid order', function () {
    Bus::fake();

    $order = Order::factory()->paid()->create();
    $payload = json_encode([
        'order_id' => $order->id,
        'transaction_id' => 'txn_late_failure',
        'status' => PaymentStatus::Failed->value,
    ], JSON_THROW_ON_ERROR);

    $this->call(
        'POST',
        '/api/v1/webhooks/payment',
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => signWebhookPayload($payload),
        ],
        content: $payload,
    )->assertOk();

    expect($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and(Payment::query()->where('transaction_id', 'txn_late_failure')->sole()->status)
        ->toBe(PaymentStatus::Failed);

    Bus::assertNotDispatched(DeliverOrderJob::class);
});
