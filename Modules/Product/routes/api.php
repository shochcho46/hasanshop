<?php

use Illuminate\Support\Facades\Route;
use Modules\Product\Http\Controllers\Api\V1\ProductController;

// Public catalog API (REST API v1, docs/api/v1.md). Names api.v1.products.*, api.v1.search.
Route::prefix('v1')->name('v1.')->middleware(['storefront.open', 'throttle:api'])->group(function () {
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/{product}', [ProductController::class, 'show'])
        ->where('product', '[A-Za-z0-9\-_]+')
        ->name('products.show');
    Route::get('search', [ProductController::class, 'search'])->name('search');
});
