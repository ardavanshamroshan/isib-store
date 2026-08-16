<?php

namespace Modules\Delivery\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Delivery\Services\SimulatedAccountDeliveryService;
use Modules\Order\Enums\OrderDeliveryStatus;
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
class DeliverOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $orderId,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [1, 5, 15];
    }

    public function handle(SimulatedAccountDeliveryService $delivery): void
    {
        $order = Order::query()->findOrFail($this->orderId);

        if ($order->delivery_status === OrderDeliveryStatus::Delivered) {
            return;
        }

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
                'delivery_status' => OrderDeliveryStatus::Delivered,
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

    public function failed(?Throwable $exception): void
    {
        Order::query()->whereKey($this->orderId)->update([
            'delivery_status' => OrderDeliveryStatus::Failed,
        ]);
    }
}
