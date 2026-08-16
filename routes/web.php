<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/*
| Account settings (session UI).
*/
Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});

/*
| Admin panel (Livewire UI) — browser-only, intentionally not part of the API.
*/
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
