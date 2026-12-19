<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\Admin\PaymentController;
use Modules\Payment\Http\Controllers\PaymentPageController;

// Customer payment pages (web group). The order's 40-character tracking token is the key.
Route::middleware('storefront.open')->prefix('payment')->name('shop.payment.')->group(function () {
    Route::get('{token}', [PaymentPageController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('show');
    // GET: checkout redirects here right after placing an online order. POST: the "Pay now" button.
    Route::get('{token}/start', [PaymentPageController::class, 'start'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('start');
    Route::post('{token}/pay', [PaymentPageController::class, 'start'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('pay');
    Route::post('{token}/cod', [PaymentPageController::class, 'switchToCod'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('cod');
});

// Admin.
Route::prefix('admin/payments')->name('admin.payments.')->middleware('auth:admin')->group(function () {
    Route::get('/', [PaymentController::class, 'index'])->middleware('permission:payments.view,admin')->name('index');
    Route::post('orders/{order}/collect', [PaymentController::class, 'collect'])->middleware('permission:payments.collect,admin')->name('collect');
    Route::post('{payment}/refund', [PaymentController::class, 'refund'])->middleware('permission:payments.collect,admin')->name('refund');
});
