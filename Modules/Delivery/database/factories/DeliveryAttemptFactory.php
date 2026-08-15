<?php

namespace Modules\Delivery\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Delivery\Enums\DeliveryAttemptStatus;
use Modules\Delivery\Models\DeliveryAttempt;
use Modules\Order\Models\Order;

/**
 * @extends Factory<DeliveryAttempt>
 */
class DeliveryAttemptFactory extends Factory
{
    protected $model = DeliveryAttempt::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'attempt_number' => 1,
            'status' => DeliveryAttemptStatus::Pending,
            'error_message' => null,
        ];
    }

    public function succeeded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeliveryAttemptStatus::Succeeded,
            'error_message' => null,
        ]);
    }

    public function failed(string $message = 'Delivery provider unavailable'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeliveryAttemptStatus::Failed,
            'error_message' => $message,
        ]);
    }
}
