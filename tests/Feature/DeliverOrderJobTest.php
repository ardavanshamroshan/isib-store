<?php

use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Jobs\DeliverOrderJob;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Delivery\Services\SimulatedAccountDeliveryService;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Models\Order;
use RuntimeException;

test('delivery job has three tries and exponential backoff', function () {
    $job = new DeliverOrderJob(1);

    expect($job->tries)->toBe(3)
        ->and($job->backoff())->toBe([1, 5, 15]);
});

test('successful delivery marks order delivered and records attempt', function () {
    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) use ($order) {
        $mock->shouldReceive('deliver')
            ->once()
            ->withArgs(fn (Order $received) => $received->is($order))
            ->andReturn([
                'username' => 'apple_id_'.$order->id.'@example.test',
                'password' => 'not-logged',
            ]);
    });

    $job = new DeliverOrderJob($order->id);
    $job->handle(app(SimulatedAccountDeliveryService::class));

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Delivered);

    $attempt = DeliveryAttempt::query()->where('order_id', $order->id)->sole();

    expect($attempt->status)->toBe(DeliveryAttemptStatus::Succeeded)
        ->and($attempt->attempt_number)->toBe(1)
        ->and($attempt->error_message)->toBeNull();
});

test('failed delivery attempt is recorded and exception is rethrown for retry', function () {
    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) {
        $mock->shouldReceive('deliver')
            ->once()
            ->andThrow(new RuntimeException('Simulated delivery provider unavailable.'));
    });

    $job = new DeliverOrderJob($order->id);

    expect(fn () => $job->handle(app(SimulatedAccountDeliveryService::class)))
        ->toThrow(RuntimeException::class, 'Simulated delivery provider unavailable.');

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Processing);

    $attempt = DeliveryAttempt::query()->where('order_id', $order->id)->sole();

    expect($attempt->status)->toBe(DeliveryAttemptStatus::Failed)
        ->and($attempt->error_message)->toBe('Simulated delivery provider unavailable.');
});

test('after all retries fail order delivery status becomes failed', function () {
    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
    ]);

    (new DeliverOrderJob($order->id))->failed(new RuntimeException('exhausted'));

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Failed);
});

test('already delivered orders are skipped', function () {
    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Delivered,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) {
        $mock->shouldNotReceive('deliver');
    });

    (new DeliverOrderJob($order->id))->handle(app(SimulatedAccountDeliveryService::class));

    expect(DeliveryAttempt::query()->where('order_id', $order->id)->count())->toBe(0);
});
