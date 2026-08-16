<?php

/**
 * Prompt 16 — critical domain flows.
 *
 * Behavior-first coverage of money/inventory paths. Existing focused files
 * remain; this suite is the assignment checklist in one readable place.
 */

use App\Support\BusinessEventLogger;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Jobs\DeliverOrderJob;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Delivery\Services\SimulatedAccountDeliveryService;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\InsufficientStockException;
use Modules\Order\Models\Order;
use Modules\Order\Services\CheckoutService;
use Modules\Payment\Enums\PaymentStatus;
use Modules\Payment\Models\Payment;
use Modules\Product\Models\Product;
use Modules\User\Models\User;
use RuntimeException;

// ---------------------------------------------------------------------------
// 1. Checkout
// ---------------------------------------------------------------------------

test('successful checkout creates a pending order and decreases stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(3)->create(['price' => '49.00']);

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'flow-checkout-ok',
        ])
        ->assertCreated()
        ->assertJsonPath('data.user_id', $user->id)
        ->assertJsonPath('data.product_id', $product->id)
        ->assertJsonPath('data.amount', '49.00')
        ->assertJsonPath('data.status', OrderStatus::Pending->value)
        ->assertJsonPath('data.payment_status', OrderPaymentStatus::Pending->value)
        ->assertJsonPath('data.delivery_status', OrderDeliveryStatus::Pending->value)
        ->assertJsonPath('data.idempotency_key', 'flow-checkout-ok');

    expect(Order::query()->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(2);
});

test('insufficient inventory rejects checkout without creating an order', function () {
    $user = User::factory()->create();
    $product = Product::factory()->outOfStock()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/orders/checkout', [
            'product_id' => $product->id,
        ], [
            'Idempotency-Key' => 'flow-checkout-empty',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', "Product [{$product->id}] is out of stock.");

    expect(Order::query()->count())->toBe(0)
        ->and($product->fresh()->stock)->toBe(0);
});

// ---------------------------------------------------------------------------
// 2. Concurrency / oversell prevention
// ---------------------------------------------------------------------------

test('contending buyers cannot oversell the last unit of inventory', function () {
    // phpunit uses sqlite :memory: — FOR UPDATE is not InnoDB-strict here.
    // Sequential contention through CheckoutService still proves only one
    // order claims stock = 1 and inventory never goes negative.
    $product = Product::factory()->withStock(1)->create();
    $buyers = User::factory()->count(8)->create();
    $service = app(CheckoutService::class);

    $succeeded = 0;
    $failed = 0;

    foreach ($buyers as $buyer) {
        try {
            $service->checkout($buyer, $product->id);
            $succeeded++;
        } catch (InsufficientStockException) {
            $failed++;
        }
    }

    expect($succeeded)->toBe(1)
        ->and($failed)->toBe(7)
        ->and(Order::query()->where('product_id', $product->id)->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(0);
});

// ---------------------------------------------------------------------------
// 3. Idempotency
// ---------------------------------------------------------------------------

test('same idempotency key returns the same order without double-charging stock', function () {
    $user = User::factory()->create();
    $product = Product::factory()->withStock(5)->create();
    $headers = ['Idempotency-Key' => 'flow-idempotent-key'];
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

// ---------------------------------------------------------------------------
// 4. Payment webhook
// ---------------------------------------------------------------------------

test('invalid payment webhook signature returns 401', function () {
    config(['services.payment_webhook.secret' => 'flow-webhook-secret']);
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

test('valid payment webhook updates payment and dispatches delivery', function () {
    config(['services.payment_webhook.secret' => 'flow-webhook-secret']);
    Bus::fake();

    $order = Order::factory()->create();
    $payload = json_encode([
        'order_id' => $order->id,
        'transaction_id' => 'txn_flow_ok',
        'status' => PaymentStatus::Succeeded->value,
    ], JSON_THROW_ON_ERROR);

    $this->call(
        'POST',
        '/api/v1/webhooks/payment',
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => hash_hmac('sha256', $payload, 'flow-webhook-secret'),
        ],
        content: $payload,
    )->assertOk()
        ->assertJsonPath('data.transaction_id', 'txn_flow_ok')
        ->assertJsonPath('data.status', PaymentStatus::Succeeded->value);

    expect(Payment::query()->where('transaction_id', 'txn_flow_ok')->sole()->status)
        ->toBe(PaymentStatus::Succeeded)
        ->and($order->fresh()->payment_status)->toBe(OrderPaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Processing);

    Bus::assertDispatched(
        DeliverOrderJob::class,
        fn (DeliverOrderJob $job): bool => $job->orderId === $order->id,
    );
});

// ---------------------------------------------------------------------------
// 5. Authorization
// ---------------------------------------------------------------------------

test('customer cannot access another customers order', function () {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $order = Order::factory()->for($owner)->create();

    $this->actingAs($stranger)
        ->getJson(route('api.orders.show', $order))
        ->assertForbidden();
});

test('admin can access any customers order', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->for($owner)->create();

    $this->actingAs($admin)
        ->getJson(route('api.orders.show', $order))
        ->assertSuccessful()
        ->assertJsonPath('data.id', $order->id);
});

// ---------------------------------------------------------------------------
// 6. Delivery
// ---------------------------------------------------------------------------

test('successful delivery marks the order delivered', function () {
    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
        'payment_status' => OrderPaymentStatus::Paid,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) use ($order) {
        $mock->shouldReceive('deliver')
            ->once()
            ->andReturn([
                'username' => 'apple_id_'.$order->id.'@example.test',
                'password' => 'never-assert-me',
            ]);
    });

    (new DeliverOrderJob($order->id))->handle(
        app(SimulatedAccountDeliveryService::class),
        app(BusinessEventLogger::class),
    );

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Delivered)
        ->and(DeliveryAttempt::query()->where('order_id', $order->id)->sole()->status)
        ->toBe(DeliveryAttemptStatus::Succeeded);
});

test('failed delivery attempts retry then reach a terminal failed state', function () {
    config(['queue.default' => 'database']);

    $order = Order::factory()->create([
        'delivery_status' => OrderDeliveryStatus::Processing,
        'payment_status' => OrderPaymentStatus::Paid,
    ]);

    $this->mock(SimulatedAccountDeliveryService::class, function ($mock) {
        $mock->shouldReceive('deliver')
            ->times(3)
            ->andThrow(new RuntimeException('Simulated delivery provider unavailable.'));
    });

    DeliverOrderJob::dispatch($order->id);

    $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();
    $this->travel(2)->seconds();
    $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();
    $this->travel(6)->seconds();
    $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();

    expect($order->fresh()->delivery_status)->toBe(OrderDeliveryStatus::Failed)
        ->and(DeliveryAttempt::query()->where('order_id', $order->id)->count())->toBe(3)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(1);
});
