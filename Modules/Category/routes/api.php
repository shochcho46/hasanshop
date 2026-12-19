<?php

use Illuminate\Support\Facades\Route;
use Modules\Category\Http\Controllers\Api\V1\CategoryController;

// Public category API (REST API v1, docs/api/v1.md). Names api.v1.categories.*.
Route::prefix('v1')->name('v1.')->middleware(['storefront.open', 'throttle:api'])->group(function () {
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/{category}/products', [CategoryController::class, 'products'])
        ->where('category', '[A-Za-z0-9\-_]+')
        ->name('categories.products');
});
