<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Modules\Order\Http\Requests\CheckoutRequest;
use Modules\Order\Http\Resources\OrderResource;
use Modules\Order\Services\CheckoutService;

#[Group('Orders', weight: 2)]
class CheckoutController extends Controller
{
    public function __construct(
        private CheckoutService $checkout,
    ) {}

    /**
     * Create an order for one product unit and decrease stock.
     *
     * Retries with the same Idempotency-Key return the original order (200)
     * instead of creating a second charge against inventory.
     */
    #[Endpoint(title: 'Checkout', description: 'Requires an authenticated session and Idempotency-Key header.')]
    #[HeaderParameter('Idempotency-Key', description: 'Client-generated key (max 128 chars) that uniquely identifies this checkout attempt.', required: true, type: 'string', example: 'checkout-request-123')]
    #[Response(status: 201, description: 'Order created')]
    #[Response(status: 200, description: 'Idempotent replay of an existing order')]
    #[Response(status: 401, description: 'Unauthenticated')]
    #[Response(status: 409, description: 'Idempotency-Key already used with a different product_id')]
    #[Response(status: 422, description: 'Validation failed or product out of stock')]
    #[Response(status: 429, description: 'Checkout rate limit exceeded')]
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
