<?php

use Illuminate\Support\Facades\Route;
use Modules\Storefront\Http\Controllers\HomeController;
use Modules\Storefront\Http\Controllers\PageController;
use Modules\Storefront\Http\Controllers\ProductController;
use Modules\Storefront\Http\Controllers\SearchController;
use Modules\Storefront\Http\Controllers\ShopController;
use Modules\Storefront\Support\StaticPages;

/*
 * Public storefront (web group: session + CSRF), closed by `storefront.open` during maintenance.
 *
 * "/" is named "home" here on purpose: module routes load after routes/web.php, so this definition
 * replaces the legacy HomeController@home route for the same URI and keeps the name "home".
 * If the Storefront module is disabled, the legacy route in routes/web.php serves "/" again.
 */
Route::middleware('storefront.open')->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('shop', [ShopController::class, 'index'])->name('shop.index');
    Route::get('category/{slug}', [ShopController::class, 'category'])->where('slug', '[A-Za-z0-9\-_]+')->name('shop.category');
    Route::get('search', [ShopController::class, 'search'])->name('shop.search');
    Route::get('search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:search-suggest')->name('shop.search.suggest');

    Route::get('product/{slug}', [ProductController::class, 'show'])->where('slug', '[A-Za-z0-9\-_]+')->name('shop.product');
    Route::post('buy-now', [ProductController::class, 'buyNow'])->middleware('throttle:60,1')->name('shop.buy-now');

    Route::get('page/{slug}', [PageController::class, 'show'])->whereIn('slug', StaticPages::slugs())->name('shop.page');
});
