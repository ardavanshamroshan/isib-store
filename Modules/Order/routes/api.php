<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\CheckoutController;
use Modules\Order\Http\Controllers\OrderController;

Route::middleware('auth:sanctum')
    ->prefix('orders')
    ->group(function () {
        // throttle before handler: abuse / flood must not burn stock locks.
        Route::post('/checkout', [CheckoutController::class, 'store'])
            ->middleware('throttle:checkout')
            ->name('orders.checkout.store');

        Route::controller(OrderController::class)
            ->group(function () {
                Route::get('/', 'index')->name('orders.index');
                Route::get('/{order}', 'show')->middleware('can:view,order')->name('orders.show');
                Route::post('/{order}/cancel', 'cancel')->middleware('can:cancel,order')->name('orders.cancel');
                Route::post('/{order}/refund', 'refund')->middleware('can:refund,order')->name('orders.refund');
            });
    });
