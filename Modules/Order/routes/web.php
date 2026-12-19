<?php

use Illuminate\Support\Facades\Route;
use Modules\Order\Http\Controllers\Admin\OrderController as AdminOrderController;
use Modules\Order\Http\Controllers\Admin\OrderNoteController;
use Modules\Order\Http\Controllers\Admin\OrderStatusController;
use Modules\Order\Http\Controllers\CheckoutController;
use Modules\Order\Http\Controllers\OrderSuccessController;
use Modules\Order\Http\Controllers\TrackingController;

// Storefront checkout, order success and public tracking (web group: session + CSRF).
// Phase 10 restyles the views; the routes and controllers stay.
Route::middleware('storefront.open')->name('shop.')->group(function () {
    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout');
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    Route::get('checkout/quote', [CheckoutController::class, 'quote'])->middleware('throttle:60,1')->name('checkout.quote');

    Route::get('order/success/{token}', [OrderSuccessController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{40}')
        ->name('order.success');

    // GET /track shows the lookup form; with order_number + phone it redirects to the token URL only
    // when both match. Throttled at 10 per minute per IP.
    Route::get('track', [TrackingController::class, 'lookup'])->middleware('throttle:order-tracking')->name('track.lookup');
    Route::get('track/{token}', [TrackingController::class, 'show'])->middleware('throttle:60,1')->name('track');
});

// Admin order management (phase 08). Every route checks an orders.* permission on the admin guard.
Route::prefix('admin/orders')->name('admin.orders.')->middleware('auth:admin')->group(function () {
    Route::get('/', [AdminOrderController::class, 'index'])->middleware('permission:orders.view,admin')->name('index');
    Route::get('export', [AdminOrderController::class, 'export'])->middleware('permission:orders.export,admin')->name('export');
    Route::get('{order}', [AdminOrderController::class, 'show'])->whereNumber('order')->middleware('permission:orders.view,admin')->name('show');
    Route::get('{order}/invoice', [AdminOrderController::class, 'invoice'])->whereNumber('order')->middleware('permission:orders.view,admin')->name('invoice');
    Route::get('{order}/packing-slip', [AdminOrderController::class, 'packingSlip'])->whereNumber('order')->middleware('permission:orders.view,admin')->name('packing-slip');

    Route::middleware('permission:orders.update,admin')->group(function () {
        Route::post('{order}/confirm', [OrderStatusController::class, 'confirm'])->whereNumber('order')->name('confirm');
        Route::post('{order}/ship', [OrderStatusController::class, 'ship'])->whereNumber('order')->name('ship');
        Route::post('{order}/deliver', [OrderStatusController::class, 'deliver'])->whereNumber('order')->name('deliver');
        Route::post('{order}/delivery-fee', [OrderStatusController::class, 'deliveryFee'])->whereNumber('order')->name('delivery-fee');
        Route::post('{order}/notes', [OrderNoteController::class, 'store'])->whereNumber('order')->name('notes.store');
    });

    Route::middleware('permission:orders.cancel,admin')->group(function () {
        Route::post('{order}/cancel', [OrderStatusController::class, 'cancel'])->whereNumber('order')->name('cancel');
        Route::post('{order}/return', [OrderStatusController::class, 'markReturned'])->whereNumber('order')->name('return');
    });
});
