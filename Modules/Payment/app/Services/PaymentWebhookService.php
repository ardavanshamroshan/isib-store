<?php

namespace Modules\Payment\Services;

use App\Support\BusinessEventLogger;
use Illuminate\Support\Facades\DB;
use Modules\Delivery\Jobs\DeliverOrderJob;
use Modules\Order\Enums\OrderDeliveryStatus;
use Modules\Order\Enums\OrderPaymentStatus;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Payment\Enums\PaymentStatus;
use Modules\Payment\Models\Payment;

class PaymentWebhookService
{
    public function __construct(
        private BusinessEventLogger $events,
    ) {}

    /**
     * @param  array{order_id: int, transaction_id: string, status: string}  $payload
     */
    public function handle(array $payload): Payment
    {
        return DB::transaction(function () use ($payload): Payment {
            $order = Order::query()->findOrFail($payload['order_id']);

            $payment = Payment::query()->firstOrNew([
                'transaction_id' => $payload['transaction_id'],
            ]);

            $payment->order_id = $order->id;
            // Store only non-sensitive gateway fields — never log secrets/signatures.
            $payment->gateway_response = [
                'order_id' => $payload['order_id'],
                'transaction_id' => $payload['transaction_id'],
                'status' => $payload['status'],
            ];

            $status = PaymentStatus::from($payload['status']);
            $alreadySucceeded = $payment->exists && $payment->status === PaymentStatus::Succeeded;

            $payment->status = $status;
            $payment->save();

            if ($status === PaymentStatus::Succeeded && ! $alreadySucceeded) {
                $order->update([
                    'payment_status' => OrderPaymentStatus::Paid,
                    'status' => OrderStatus::Completed,
                    'delivery_status' => OrderDeliveryStatus::Processing,
                ]);

                // afterCommit: job must not run against uncommitted payment/order rows.
                // Dispatch only — never wait for delivery to finish (webhook stays fast).
                DeliverOrderJob::dispatch($order->id)->afterCommit();

                $this->events->log('payment.received', [
                    'order_id' => $order->id,
                    'user_id' => $order->user_id,
                    'payment_id' => $payment->id,
                    'status' => $payment->status->value,
                ]);
            }

            if ($status === PaymentStatus::Failed) {
                $order->update([
                    'payment_status' => OrderPaymentStatus::Failed,
                ]);

                $this->events->log('payment.failed', [
                    'order_id' => $order->id,
                    'user_id' => $order->user_id,
                    'payment_id' => $payment->id,
                    'status' => $payment->status->value,
                ]);
            }

            return $payment->refresh();
        });
    }
}
