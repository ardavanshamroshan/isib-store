<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Modules\Order\Actions\CancelOrderAction;
use Modules\Order\Actions\RefundOrderAction;
use Modules\Order\Http\Resources\OrderResource;
use Modules\Order\Models\Order;
use Modules\User\Models\User;

#[Group('Orders', weight: 2)]
class OrderController extends Controller
{
    public function __construct(
        private CancelOrderAction $cancelOrder,
        private RefundOrderAction $refundOrder,
    ) {}

    /**
     * List orders for the authenticated customer (own rows) or every order for admins.
     */
    #[Endpoint(title: 'List orders', description: 'Customers see only their orders. Admins see all.')]
    #[Response(status: 401, description: 'Unauthenticated')]
    public function index(): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = Auth::user();

        $orders = Order::query()
            ->when(
                ! $user->isAdmin(),
                fn ($query) => $query->where('user_id', $user->id),
            )
            ->latest('id')
            ->get();

        return OrderResource::collection($orders);
    }

    /**
     * Show a single order when the caller may view it.
     */
    #[Endpoint(title: 'Show order')]
    #[Response(status: 401, description: 'Unauthenticated')]
    #[Response(status: 403, description: 'Forbidden — not the owner and not an admin')]
    #[Response(status: 404, description: 'Order not found')]
    public function show(Order $order): OrderResource
    {
        $this->authorize('view', $order);

        return OrderResource::make($order);
    }

    /**
     * Cancel an order (admin only).
     */
    #[Endpoint(title: 'Cancel order')]
    #[Response(status: 403, description: 'Forbidden — customers cannot cancel')]
    #[Response(status: 422, description: 'Order has already been delivered')]
    public function cancel(Order $order): OrderResource
    {
        $this->authorize('cancel', $order);

        return OrderResource::make($this->cancelOrder->handle($order));
    }

    /**
     * Refund a paid order (admin only).
     */
    #[Endpoint(title: 'Refund order')]
    #[Response(status: 403, description: 'Forbidden — customers cannot refund')]
    #[Response(status: 422, description: 'Order has not been paid or is not refundable')]
    public function refund(Order $order): OrderResource
    {
        $this->authorize('refund', $order);

        return OrderResource::make($this->refundOrder->handle($order));
    }
}
