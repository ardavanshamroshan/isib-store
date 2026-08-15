<?php

namespace Modules\Payment\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Payment\Exceptions\InvalidWebhookSignatureException;
use Symfony\Component\HttpFoundation\Response;

class VerifyPaymentWebhookSignature
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Signature check before FormRequest / service trusts any field.
        $secret = (string) config('services.payment_webhook.secret');
        $signature = $request->header('X-Signature');
        $rawPayload = $request->getContent();

        if ($secret === '' || $signature === null || $signature === '') {
            throw InvalidWebhookSignatureException::invalid();
        }

        $expected = hash_hmac('sha256', $rawPayload, $secret);

        // Timing-safe compare blocks signature length/oracle guessing.
        if (! hash_equals($expected, $signature)) {
            throw InvalidWebhookSignatureException::invalid();
        }

        return $next($request);
    }
}
