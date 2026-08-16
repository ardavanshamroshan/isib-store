<?php

namespace Modules\Delivery\Services;

use Modules\Order\Models\Order;
use RuntimeException;

class SimulatedAccountDeliveryService
{
    /**
     * Pretend to call an external digital-goods provider.
     *
     * @return array{username: string, password: string}
     */
    public function deliver(Order $order): array
    {
        // Simulated network latency — real providers are slow and unreliable.
        usleep(200_000);

        // ~30% transient failure so queue retries are exercised in local/dev.
        if (random_int(1, 100) <= 30) {
            throw new RuntimeException('Simulated delivery provider unavailable.');
        }

        return [
            'username' => 'apple_id_'.$order->id.'@example.test',
            // Credentials must never be written to application logs.
            'password' => bin2hex(random_bytes(8)),
        ];
    }
}
