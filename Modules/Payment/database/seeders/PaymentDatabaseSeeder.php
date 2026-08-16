<?php

namespace Modules\Payment\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Models\Order;
use Modules\Payment\Enums\PaymentStatus;
use Modules\Payment\Models\Payment;

/**
 * Gateway rows that mirror the seeded order payment statuses.
 */
class PaymentDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Order::query()
            ->where('payment_status', OrderPaymentStatus::Paid)
            ->each(function (Order $order): void {
                Payment::factory()->succeeded()->create([
                    'order_id' => $order->id,
                    'transaction_id' => 'txn_seed_ok_'.$order->id,
                    'gateway_response' => [
                        'order_id' => $order->id,
                        'transaction_id' => 'txn_seed_ok_'.$order->id,
                        'status' => PaymentStatus::Succeeded->value,
                    ],
                ]);
            });

        Order::query()
            ->where('payment_status', OrderPaymentStatus::Failed)
            ->each(function (Order $order): void {
                Payment::factory()->failed()->create([
                    'order_id' => $order->id,
                    'transaction_id' => 'txn_seed_fail_'.$order->id,
                    'gateway_response' => [
                        'order_id' => $order->id,
                        'transaction_id' => 'txn_seed_fail_'.$order->id,
                        'status' => PaymentStatus::Failed->value,
                    ],
                ]);
            });
    }
}
