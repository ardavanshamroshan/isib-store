<?php

use App\Support\BusinessEventLogger;
use Illuminate\Support\Facades\DB;
use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Jobs\DeliverOrderJob;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Delivery\Services\SimulatedAccountDeliveryService;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use RuntimeException;

test('delivery job is configured with three tries and exponential backoff', function () {
    $job = new DeliverOrderJob(1);

    expect($job->tries)->toBe(3)
        ->and($job->maxExceptions)->toBe(3)
        ->and($job->timeout)->toBe(60)
        ->and($job->backoff())->toBe([1, 5, 15]);
});

test('successful delivery marks the order completed and records an attempt', function () {
    $order = Order::factory()->paid()->create();

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) use ($order) {
        $mock->shouldReceive('deliver')
            ->once()
            ->withArgs(fn (Order $received) => $received->is($order))
            ->andReturn([
                'username' => 'apple_id_'.$order->id.'@example.test',
                'password' => 'not-logged',
            ]);
    });

    (new DeliverOrderJob($order->id))->handle(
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

test('forced failures retry then reach a terminal failed delivery state', function () {
    config(['queue.default' => 'database']);

    $order = Order::factory()->paid()->create();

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
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(1);
});
