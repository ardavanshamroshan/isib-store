<?php

use Illuminate\Support\Facades\Route;
use Modules\Product\Http\Controllers\ProductController;

/*
| Product module API routes.
|
| Catalog listing is cached (`products:list`). Inventory availability for
| purchase decisions stays on the Order/Checkout path with a live row lock —
| never served from this cache alone.
*/
Route::get('/products', [ProductController::class, 'index'])
    ->name('products.index');
