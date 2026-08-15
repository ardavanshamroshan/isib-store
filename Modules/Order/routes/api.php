<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\CheckoutController;

Route::controller(CheckoutController::class)
    ->middleware('auth')
    ->prefix('orders')
    ->group(function () {
        Route::post('/checkout', 'store')->name('orders.checkout.store');
    });
