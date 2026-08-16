<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PaymentWebhookController;
use Modules\Payment\Http\Middleware\VerifyPaymentWebhookSignature;

// throttle first so forged signatures still consume the IP budget (anti brute-force).
Route::post('/webhooks/payment', [PaymentWebhookController::class, 'store'])
    ->middleware([
        'throttle:payment-webhook',
        VerifyPaymentWebhookSignature::class,
    ])
    ->name('webhooks.payment');
