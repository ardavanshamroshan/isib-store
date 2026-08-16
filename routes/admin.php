<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('dashboard')
    ->group(function (): void {
        Route::livewire('/', 'pages::admin.dashboard')->name('dashboard');
        Route::livewire('/products', 'pages::admin.products')->name('admin.products');
        Route::livewire('/orders', 'pages::admin.orders')->name('admin.orders');
        Route::livewire('/payments', 'pages::admin.payments')->name('admin.payments');
        Route::livewire('/deliveries', 'pages::admin.deliveries')->name('admin.deliveries');
        Route::livewire('/logs', 'pages::admin.logs')->name('admin.logs');
    });
