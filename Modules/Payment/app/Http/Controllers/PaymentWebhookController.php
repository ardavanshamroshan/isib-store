<?php

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Payment\Http\Requests\PaymentWebhookRequest;
use Modules\Payment\Http\Resources\PaymentResource;
use Modules\Payment\Services\PaymentWebhookService;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private PaymentWebhookService $webhooks,
    ) {}

    public function store(PaymentWebhookRequest $request): JsonResponse
    {
        $payment = $this->webhooks->handle($request->validated());

        return PaymentResource::make($payment)
            ->response()
            ->setStatusCode(200);
    }
}