<?php

use Illuminate\Support\Facades\Route;
use Modules\Cart\Http\Controllers\CartController;

// Storefront cart (web group: session + CSRF). Phase 10 restyles cart::index.
Route::prefix('cart')
    ->name('shop.cart.')
    ->middleware(['storefront.open', 'throttle:60,1'])
    ->group(function () {
        Route::get('/', [CartController::class, 'index'])->name('index');
        Route::get('summary', [CartController::class, 'summary'])->name('summary');
        Route::post('items', [CartController::class, 'store'])->name('items.store');
        Route::patch('items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('items.update');
        Route::delete('items/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('items.destroy');
    });
