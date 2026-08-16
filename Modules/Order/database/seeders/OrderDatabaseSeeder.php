<?php

namespace Modules\Order\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\User\Models\User;

/**
 * Realistic order history across customers and lifecycle states.
 *
 * Payments and delivery attempts are attached by the Payment / Delivery
 * seeders so each module stays responsible for its own table.
 */
class OrderDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $customer1 = User::query()->where('email', 'customer1@isib.test')->sole();
        $customer2 = User::query()->where('email', 'customer2@isib.test')->sole();
        $customer3 = User::query()->where('email', 'customer3@isib.test')->sole();

        $premium = Product::query()->where('name', 'اپل آیدی پریمیوم')->sole();
        $developer = Product::query()->where('name', 'اکانت توسعه‌دهنده اپل')->sole();
        $subscription = Product::query()->where('name', 'اشتراک اپلیکیشن‌ها')->sole();

        // Awaiting payment — stock already reserved at checkout.
        $this->order($customer1, $premium, [
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'delivery_status' => OrderDeliveryStatus::Pending,
            'idempotency_key' => 'seed-pending-'.$customer1->id,
        ]);

        // Paid; delivery still processing (webhook succeeded, job not finished).
        $this->order($customer1, $developer, [
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Paid,
            'delivery_status' => OrderDeliveryStatus::Processing,
            'idempotency_key' => 'seed-paid-'.$customer1->id,
        ]);

        // Fully fulfilled after successful delivery.
        $this->order($customer2, $premium, [
            'status' => OrderStatus::Completed,
            'payment_status' => OrderPaymentStatus::Paid,
            'delivery_status' => OrderDeliveryStatus::Delivered,
            'idempotency_key' => 'seed-completed-'.$customer2->id,
        ]);

        // Payment accepted but delivery exhausted retries.
        $this->order($customer2, $subscription, [
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Paid,
            'delivery_status' => OrderDeliveryStatus::Failed,
            'idempotency_key' => 'seed-delivery-failed-'.$customer2->id,
        ]);

        // Cancelled before payment — stock restored by CancelOrderAction in real flows.
        $this->order($customer3, $developer, [
            'status' => OrderStatus::Cancelled,
            'payment_status' => OrderPaymentStatus::Pending,
            'delivery_status' => OrderDeliveryStatus::Pending,
            'idempotency_key' => 'seed-cancelled-'.$customer3->id,
        ]);

        // Payment declined by the gateway.
        $this->order($customer3, $premium, [
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Failed,
            'delivery_status' => OrderDeliveryStatus::Pending,
            'idempotency_key' => 'seed-payment-failed-'.$customer3->id,
        ]);
    }

    /**
     * @param  array{
     *     status: OrderStatus,
     *     payment_status: OrderPaymentStatus,
     *     delivery_status: OrderDeliveryStatus,
     *     idempotency_key: string
     * }  $state
     */
    private function order(User $customer, Product $product, array $state): Order
    {
        return Order::factory()
            ->for($customer)
            ->for($product)
            ->create([
                'amount' => $product->price,
                'status' => $state['status'],
                'payment_status' => $state['payment_status'],
                'delivery_status' => $state['delivery_status'],
                'idempotency_key' => $state['idempotency_key'],
            ]);
    }
}
