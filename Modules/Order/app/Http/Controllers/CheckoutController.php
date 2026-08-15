<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Order\Http\Requests\CheckoutRequest;
use Modules\Order\Http\Resources\OrderResource;
use Modules\Order\Services\CheckoutService;

class CheckoutController extends Controller
{
    public function __construct(
        private CheckoutService $checkout,
    ) {}

    public function store(CheckoutRequest $request): JsonResponse
    {
        $order = $this->checkout->checkout(
            user: $request->user(),
            productId: $request->integer('product_id'),
            idempotencyKey: $request->idempotencyKey(),
        );

        return OrderResource::make($order)
            ->response()
            ->setStatusCode($order->wasRecentlyCreated ? 201 : 200);
    }
}
