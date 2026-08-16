<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Order\Actions\CancelOrderAction;
use Modules\Order\Actions\RefundOrderAction;
use Modules\Order\Http\Resources\OrderResource;
use Modules\Order\Models\Order;

class OrderController extends Controller
{
    public function __construct(
        private CancelOrderAction $cancelOrder,
        private RefundOrderAction $refundOrder,
    ) {}

    public function show(Order $order): OrderResource
    {
        $this->authorize('view', $order);

        return OrderResource::make($order);
    }

    public function cancel(Order $order): OrderResource
    {
        $this->authorize('cancel', $order);

        return OrderResource::make($this->cancelOrder->handle($order));
    }

    public function refund(Order $order): OrderResource
    {
        $this->authorize('refund', $order);

        return OrderResource::make($this->refundOrder->handle($order));
    }
}
