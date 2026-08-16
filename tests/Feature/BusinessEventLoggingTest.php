<?php

use App\Support\BusinessEventLogger;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Modules\Delivery\Jobs\DeliverOrderJob;
use Modules\Delivery\Services\SimulatedAccountDeliveryService;
use Modules\Order\Actions\CancelOrderAction;
use Modules\Order\Actions\CreateOrderAction;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Models\Order;
use Modules\Payment\Enums\PaymentStatus;
use Modules\Payment\Services\PaymentWebhookService;
use Modules\Product\Models\Product;
use Modules\User\Models\User;
use RuntimeException;

test('order.created is logged without sensitive fields', function () {
    Log::spy();

    $user = User::factory()->create();
    $product = Product::factory()->withStock(2)->create();

    $order = app(CreateOrderAction::class)->handle($user, $product, 'log-create-key');

    Log::shouldHaveReceived('info')
        ->withArgs(function (string $message, array $context) use ($order, $user): bool {
            return $message === 'order.created'
                && $context['event'] === 'order.created'
                && $context['order_id'] === $order->id
                && $context['user_id'] === $user->id
                && $context['status'] === 'pending'
                && ! array_key_exists('password', $context)
                && ! array_key_exists('signature', $context);
        })
        ->once();
});

test('order.cancelled is logged when status changes', function () {
    Log::spy();

    $order = Order::factory()->create();

    app(CancelOrderAction::class)->handle($order);

    Log::shouldHaveReceived('info')
        ->withArgs(function (string $message, array $context) use ($order): bool {
            return $message === 'order.cancelled'
                && $context['event'] === 'order.cancelled'
                && $context['order_id'] === $order->id
                && $context['status'] === 'cancelled';
        })
        ->once();
});

test('payment.received and payment.failed are logged from webhook service', function () {
    Bus::fake();
    Log::spy();

    $order = Order::factory()->create();
    $webhooks = app(PaymentWebhookService::class);

    $webhooks->handle([
        'order_id' => $order->id,
        'transaction_id' => 'txn_log_ok',
        'status' => PaymentStatus::Succeeded->value,
    ]);

    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message, array $context): bool => $message === 'payment.received'
            && $context['order_id'] === $order->id
            && $context['status'] === 'succeeded'
            && ! array_key_exists('signature', $context))
        ->once();

    Log::spy();

    $webhooks->handle([
        'order_id' => $order->id,
        'transaction_id' => 'txn_log_fail',
        'status' => PaymentStatus::Failed->value,
    ]);

    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message, array $context): bool => $message === 'payment.failed'
            && $context['order_id'] === $order->id
            && $context['status'] === 'failed')
        ->once();
});

test('delivery started completed and failed events are logged', function () {
    Log::spy();

    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
        'payment_status' => OrderPaymentStatus::Paid,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) {
        $mock->shouldReceive('deliver')->once()->andReturn([
            'username' => 'secret-user',
            'password' => 'secret-pass',
        ]);
    });

    $job = new DeliverOrderJob($order->id);
    $job->handle(
        app(SimulatedAccountDeliveryService::class),
        app(BusinessEventLogger::class),
    );

    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message): bool => $message === 'delivery.started')
        ->once();

    Log::shouldHaveReceived('info')
        ->withArgs(function (string $message, array $context) use ($order): bool {
            return $message === 'delivery.completed'
                && $context['order_id'] === $order->id
                && $context['status'] === 'delivered'
                && ! array_key_exists('password', $context)
                && ! array_key_exists('username', $context);
        })
        ->once();

    Log::spy();

    (new DeliverOrderJob($order->id))->failed(new RuntimeException('exhausted'));

    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message, array $context): bool => $message === 'delivery.failed'
            && $context['order_id'] === $order->id
            && $context['status'] === 'failed')
        ->once();
});
