<?php

use App\Support\BusinessEventLogger;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\DB;
use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Jobs\DeliverOrderJob;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Delivery\Services\SimulatedAccountDeliveryService;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use RuntimeException;

test('delivery job has three tries, max exceptions, and exponential backoff', function () {
    $job = new DeliverOrderJob(1);

    expect($job->tries)->toBe(3)
        ->and($job->maxExceptions)->toBe(3)
        ->and($job->timeout)->toBe(60)
        ->and($job->backoff())->toBe([1, 5, 15])
        ->and($job->uniqueId())->toBe('1')
        ->and($job)->toBeInstanceOf(ShouldBeUnique::class);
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
    $job->handle(
        app(SimulatedAccountDeliveryService::class),
        app(BusinessEventLogger::class),
    );

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Delivered)
        ->and($order->fresh()->status)->toBe(OrderStatus::Completed);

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

    expect(fn () => $job->handle(
        app(SimulatedAccountDeliveryService::class),
        app(BusinessEventLogger::class),
    ))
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

    (new DeliverOrderJob($order->id))->handle(
        app(SimulatedAccountDeliveryService::class),
        app(BusinessEventLogger::class),
    );

    expect(DeliveryAttempt::query()->where('order_id', $order->id)->count())->toBe(0);
});

test('cancelled orders are never delivered or marked failed', function () {
    $order = Order::factory()->cancelled()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) {
        $mock->shouldNotReceive('deliver');
    });

    $job = new DeliverOrderJob($order->id);
    $job->handle(
        app(SimulatedAccountDeliveryService::class),
        app(BusinessEventLogger::class),
    );
    $job->failed(new RuntimeException('worker terminated after cancellation'));

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Processing)
        ->and(DeliveryAttempt::query()->where('order_id', $order->id)->count())->toBe(0);
});

test('forced failures retry with backoff then terminal failed state and failed_jobs row', function () {
    config(['queue.default' => 'database']);

    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) {
        $mock->shouldReceive('deliver')
            ->times(3)
            ->andThrow(new RuntimeException('Simulated delivery provider unavailable.'));
    });

    DeliverOrderJob::dispatch($order->id);

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
    ])->assertSuccessful();

    $this->travel(2)->seconds();

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
    ])->assertSuccessful();

    $this->travel(6)->seconds();

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
    ])->assertSuccessful();

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Failed)
        ->and(DeliveryAttempt::query()->where('order_id', $order->id)->count())->toBe(3)
        ->and(DeliveryAttempt::query()->where('order_id', $order->id)->where('status', DeliveryAttemptStatus::Failed)->count())->toBe(3)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(1);
});

test('transient failure then success delivers without infinite retries', function () {
    config(['queue.default' => 'database']);

    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) use ($order) {
        $mock->shouldReceive('deliver')
            ->twice()
            ->andReturnUsing(function () use ($order) {
                static $calls = 0;
                $calls++;

                if ($calls === 1) {
                    throw new RuntimeException('Simulated delivery provider unavailable.');
                }

                return [
                    'username' => 'apple_id_'.$order->id.'@example.test',
                    'password' => 'recovered',
                ];
            });
    });

    DeliverOrderJob::dispatch($order->id);

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
    ])->assertSuccessful();

    $this->travel(2)->seconds();

    $this->artisan('queue:work', [
        'connection' => 'database',
        '--once' => true,
    ])->assertSuccessful();

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Delivered)
        ->and(DeliveryAttempt::query()->where('order_id', $order->id)->count())->toBe(2)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});
