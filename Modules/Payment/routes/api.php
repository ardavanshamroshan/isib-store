<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\PaymentWebhookController;
use Modules\Payment\Http\Middleware\VerifyPaymentWebhookSignature;

Route::post('/webhooks/payment', [PaymentWebhookController::class, 'store'])
    ->middleware(VerifyPaymentWebhookSignature::class)
    ->name('webhooks.payment');
