<?php

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Modules\Payment\Http\Requests\PaymentWebhookRequest;
use Modules\Payment\Http\Resources\PaymentResource;
use Modules\Payment\Services\PaymentWebhookService;

#[Group('Payment', weight: 3)]
class PaymentWebhookController extends Controller
{
    public function __construct(
        private PaymentWebhookService $webhooks,
    ) {}

    /**
     * Ingest a payment provider callback.
     *
     * Signature is verified against the raw request body before validation runs.
     * A successful payment dispatches asynchronous account delivery.
     */
    #[Endpoint(title: 'Payment webhook')]
    #[HeaderParameter(
        'X-Signature',
        description: 'HMAC-SHA256 hex digest of the raw JSON body using the payment webhook secret.',
        required: true,
        type: 'string',
        example: 'a1b2c3…',
    )]
    #[Response(status: 200, description: 'Payment recorded (or idempotent replay)')]
    #[Response(status: 401, description: 'Missing or invalid X-Signature')]
    #[Response(status: 422, description: 'Payload failed validation')]
    #[Response(status: 429, description: 'Webhook rate limit exceeded')]
    public function store(PaymentWebhookRequest $request): JsonResponse
    {
        $payment = $this->webhooks->handle($request->validated());

        return PaymentResource::make($payment)
            ->response()
            ->setStatusCode(200);
    }
}
