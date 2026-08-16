<?php

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\Api\AuthController;

/*
| User module API routes — bearer-token authentication for the JSON API.
| Token issuance is public (throttled to blunt credential stuffing); the
| remaining endpoints require a valid Sanctum token.
*/
Route::prefix('auth')->group(function (): void {
    Route::post('/token', [AuthController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('auth.token.store');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/user', [AuthController::class, 'me'])->name('auth.user');
        Route::post('/logout', [AuthController::class, 'destroy'])->name('auth.logout');
    });
});
