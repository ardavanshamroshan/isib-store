<?php

use App\Support\BusinessEventLogger;
use Illuminate\Support\Facades\Bus;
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

beforeEach(fn () => freshBusinessLog());

afterEach(function () {
    $path = storage_path('logs/testing-business.log');

    if (is_file($path)) {
        unlink($path);
    }
});

test('order.created is written to the business channel without sensitive fields', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(2)->create();

    $order = app(CreateOrderAction::class)->handle($user, $product, 'log-create-key');

    $entry = collect(businessLogEntries())->firstWhere('event', 'order.created');

    expect($entry)->not->toBeNull()
        ->and($entry['level'])->toBe('info')
        ->and($entry['context']['order_id'])->toBe($order->id)
        ->and($entry['context']['user_id'])->toBe($user->id)
        ->and($entry['context']['status'])->toBe('pending')
        ->and(array_key_exists('password', $entry['context']))->toBeFalse()
        ->and(array_key_exists('signature', $entry['context']))->toBeFalse();
});

test('order.cancelled is logged when status changes', function () {
    $order = Order::factory()->create();

    app(CancelOrderAction::class)->handle($order);

    $entry = collect(businessLogEntries())->firstWhere('event', 'order.cancelled');

    expect($entry)->not->toBeNull()
        ->and($entry['context']['order_id'])->toBe($order->id)
        ->and($entry['context']['status'])->toBe('cancelled');
});

test('payment.received and payment.failed are logged from webhook service', function () {
    Bus::fake();

    $succeededOrder = Order::factory()->create();
    $failedOrder = Order::factory()->create();
    $webhooks = app(PaymentWebhookService::class);

    $webhooks->handle([
        'order_id' => $succeededOrder->id,
        'transaction_id' => 'txn_log_ok',
        'status' => PaymentStatus::Succeeded->value,
        'signature' => 'hmac-should-never-be-logged',
    ]);

    $webhooks->handle([
        'order_id' => $failedOrder->id,
        'transaction_id' => 'txn_log_fail',
        'status' => PaymentStatus::Failed->value,
    ]);

    $received = collect(businessLogEntries())->firstWhere('event', 'payment.received');
    $failed = collect(businessLogEntries())->firstWhere('event', 'payment.failed');

    expect($received['context']['order_id'])->toBe($succeededOrder->id)
        ->and($received['context']['status'])->toBe('succeeded')
        ->and($failed['context']['order_id'])->toBe($failedOrder->id)
        ->and($failed['context']['status'])->toBe('failed')
        ->and(businessLogContents())->not->toContain('hmac-should-never-be-logged');
});

test('delivery started completed and failed events are logged without credentials', function () {
    $succeededOrder = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
        'payment_status' => OrderPaymentStatus::Paid,
    ]);
    $failedOrder = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
        'payment_status' => OrderPaymentStatus::Paid,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) {
        $mock->shouldReceive('deliver')->once()->andReturn([
            'username' => 'secret-user',
            'password' => 'secret-pass',
        ]);
    });

    (new DeliverOrderJob($succeededOrder->id))->handle(
        app(SimulatedAccountDeliveryService::class),
        app(BusinessEventLogger::class),
    );

    (new DeliverOrderJob($failedOrder->id))->failed(new RuntimeException('exhausted'));

    $events = collect(businessLogEntries());

    expect($events->firstWhere('event', 'delivery.started'))->not->toBeNull()
        ->and($events->firstWhere('event', 'delivery.completed')['context']['status'])->toBe('delivered')
        ->and($events->firstWhere('event', 'delivery.failed')['context']['status'])->toBe('failed')
        ->and(businessLogContents())
        ->not->toContain('secret-pass')
        ->not->toContain('secret-user');
});

test('business events stay out of the default log channel', function () {
    $defaultLog = storage_path('logs/testing-default.log');
    config(['logging.channels.single.path' => $defaultLog]);

    if (is_file($defaultLog)) {
        unlink($defaultLog);
    }

    app(BusinessEventLogger::class)->log('order.created', ['order_id' => 1]);

    expect(businessLogContents())->toContain('order.created')
        ->and(is_file($defaultLog))->toBeFalse();
});
