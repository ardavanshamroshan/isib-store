<?php

namespace Modules\Delivery\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Models\Order;

/**
 * Delivery attempt history for completed and exhausted-retry orders.
 */
class DeliveryDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Order::query()
            ->where('delivery_status', OrderDeliveryStatus::Delivered)
            ->each(function (Order $order): void {
                // One successful attempt after a transient provider blip.
                DeliveryAttempt::factory()->failed('Simulated delivery provider unavailable.')->create([
                    'order_id' => $order->id,
                    'attempt_number' => 1,
                ]);

                DeliveryAttempt::factory()->succeeded()->create([
                    'order_id' => $order->id,
                    'attempt_number' => 2,
                ]);
            });

        Order::query()
            ->where('delivery_status', OrderDeliveryStatus::Failed)
            ->each(function (Order $order): void {
                // Three failed attempts matching DeliverOrderJob::$tries = 3.
                foreach ([1, 2, 3] as $attempt) {
                    DeliveryAttempt::factory()->failed('Simulated delivery provider unavailable.')->create([
                        'order_id' => $order->id,
                        'attempt_number' => $attempt,
                    ]);
                }
            });
    }
}
