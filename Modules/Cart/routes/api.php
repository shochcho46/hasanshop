<?php

use Illuminate\Support\Facades\Route;
use Modules\Cart\Http\Controllers\Api\V1\CartApiController;

// Public cart API (REST API v1, docs/api/v1.md; names api.v1.cart.*). The cart is identified by the
// X-Cart-Token header; the response always carries data.cart_token (and the X-Cart-Token header once a
// cart exists). A Passport bearer token is honoured when present but never required.
Route::prefix('v1/cart')
    ->name('v1.cart.')
    ->middleware(['storefront.open', 'throttle:api'])
    ->group(function () {
        Route::get('/', [CartApiController::class, 'index'])->name('index');
        Route::post('/', [CartApiController::class, 'store'])->name('store');
        Route::put('{item}', [CartApiController::class, 'update'])->whereNumber('item')->name('update');
        Route::delete('{item}', [CartApiController::class, 'destroy'])->whereNumber('item')->name('destroy');
    });
