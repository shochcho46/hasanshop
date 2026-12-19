<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\Api\V1\CheckoutApiController;
use Modules\Order\Http\Controllers\Api\V1\DeliveryQuoteApiController;
use Modules\Order\Http\Controllers\Api\V1\MyOrderController;
use Modules\Order\Http\Controllers\Api\V1\OrderTrackingApiController;

// REST API v1 order endpoints (docs/api/v1.md). Names api.v1.*.
Route::prefix('v1')->name('v1.')->group(function () {
    Route::middleware('storefront.open')->group(function () {
        Route::post('checkout', [CheckoutApiController::class, 'store'])
            ->middleware('throttle:checkout')
            ->name('checkout.store');

        Route::get('delivery/quote', DeliveryQuoteApiController::class)
            ->middleware('throttle:api')
            ->name('delivery.quote');

        // Public token tracking (masked phone, area only).
        Route::get('orders/track/{token}', [OrderTrackingApiController::class, 'show'])
            ->middleware('throttle:tracking')
            ->name('orders.track');

        // Phase 05 path, kept as an alias of orders/track/{token}.
        Route::get('track/{token}', [OrderTrackingApiController::class, 'show'])
            ->middleware('throttle:api')
            ->name('track.show');
    });

    Route::middleware(['auth:api', 'throttle:api'])->prefix('my-orders')->name('my-orders.')->group(function () {
        Route::get('/', [MyOrderController::class, 'index'])->name('index');
        Route::get('{order}', [MyOrderController::class, 'show'])->where('order', '[A-Za-z0-9\-]+')->name('show');
        Route::get('{order}/tracking', [MyOrderController::class, 'tracking'])->where('order', '[A-Za-z0-9\-]+')->name('tracking');
    });
});
