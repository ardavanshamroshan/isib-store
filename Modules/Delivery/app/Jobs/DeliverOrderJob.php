<?php

namespace Modules\Delivery\Jobs;

use App\Support\BusinessEventLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Delivery\Services\SimulatedAccountDeliveryService;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Throwable;

/**
 * Async account delivery after payment succeeds.
 *
 * Why a queue: webhook handlers must ACK the gateway quickly. Calling an
 * external delivery API inline would add latency and risk gateway timeouts /
 * duplicate webhook retries. Dispatching here keeps HTTP fast and isolated.
 *
 * Why retries: external providers fail transiently (timeouts, rate limits).
 * A single blip should not permanently fail a paid order.
 *
 * Why exponential backoff: immediate retries stampede a sick provider and
 * waste capacity. Spreading attempts (1s → 5s → 15s) gives the dependency
 * time to recover without hammering it.
 */
class DeliverOrderJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Hard cap — never retry forever even if the worker passes a higher --tries. */
    public int $tries = 3;

    /** Same ceiling for unhandled exceptions (guards against infinite release loops). */
    public int $maxExceptions = 3;

    /** Must stay below config queue.connections.redis.retry_after (90). */
    public int $timeout = 60;

    /** Keep duplicate deliveries out of the queue throughout retries. */
    public int $uniqueFor = 3600;

    public function __construct(
        public int $orderId,
    ) {}

    /**
     * Exponential delays (seconds) between attempt 1→2, 2→3.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [1, 5, 15];
    }

    public function uniqueId(): string
    {
        return (string) $this->orderId;
    }

    public function handle(SimulatedAccountDeliveryService $delivery, BusinessEventLogger $events): void
    {
        $order = Order::query()->findOrFail($this->orderId);

        if (
            $order->status === OrderStatus::Cancelled
            || $order->delivery_status === OrderDeliveryStatus::Delivered
        ) {
            return;
        }

        $events->log('delivery.started', [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'attempt' => $this->attempts(),
            'status' => $order->delivery_status->value,
        ]);

        try {
            // Account payload is intentionally not persisted or logged —
            // production would write to an encrypted vault / one-time reveal store.
            $delivery->deliver($order);

            DeliveryAttempt::query()->create([
                'order_id' => $order->id,
                'attempt_number' => $this->attempts(),
                'status' => DeliveryAttemptStatus::Succeeded,
                'error_message' => null,
            ]);

            $order->update([
                'status' => OrderStatus::Completed,
                'delivery_status' => OrderDeliveryStatus::Delivered,
            ]);

            $events->log('delivery.completed', [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'attempt' => $this->attempts(),
                'status' => OrderDeliveryStatus::Delivered->value,
            ]);
        } catch (Throwable $exception) {
            DeliveryAttempt::query()->create([
                'order_id' => $order->id,
                'attempt_number' => $this->attempts(),
                'status' => DeliveryAttemptStatus::Failed,
                'error_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * Invoked once when the queue marks the job permanently failed
     * (after $tries / $maxExceptions). Also leaves a row in `failed_jobs`
     * for ops visibility via `php artisan queue:failed`.
     */
    public function failed(?Throwable $exception): void
    {
        $order = Order::query()->find($this->orderId);

        if (
            $order === null
            || $order->status === OrderStatus::Cancelled
            || $order->delivery_status === OrderDeliveryStatus::Delivered
        ) {
            return;
        }

        $order->update([
            'delivery_status' => OrderDeliveryStatus::Failed,
        ]);

        app(BusinessEventLogger::class)->log('delivery.failed', [
            'order_id' => $this->orderId,
            'user_id' => $order->user_id,
            'status' => OrderDeliveryStatus::Failed->value,
        ]);
    }
}
