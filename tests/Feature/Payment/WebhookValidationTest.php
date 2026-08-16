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

test('invalid payment webhook signature returns 401', function () {
    Bus::fake();

    $order = Order::factory()->create();

    $this->postJson('/api/v1/webhooks/payment', [
        'order_id' => $order->id,
        'transaction_id' => 'txn_bad_sig',
        'status' => PaymentStatus::Succeeded->value,
    ], [
        'X-Signature' => 'definitely-not-valid',
    ])->assertUnauthorized();

    Bus::assertNotDispatched(DeliverOrderJob::class);
    expect(Payment::query()->count())->toBe(0);
});

test('valid payment webhook updates payment and dispatches the job', function () {
    Bus::fake();

    $order = Order::factory()
        ->for(User::factory()->create())
        ->for(Product::factory()->withStock(1)->create())
        ->create();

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
        ->assertJsonPath('data.status', PaymentStatus::Succeeded->value);

    expect(Payment::query()->where('transaction_id', 'txn_ok_123')->sole()->status)
        ->toBe(PaymentStatus::Succeeded)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Processing);

    Bus::assertDispatched(
        DeliverOrderJob::class,
        fn (DeliverOrderJob $job): bool => $job->orderId === $order->id,
    );
});
