<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\SslCommerzController;

// SSLCommerz browser callbacks: no session, no CSRF (see RouteServiceProvider). Every one re-verifies
// with the SSLCommerz validation API; the posted status is never trusted.
Route::prefix('payment/sslcommerz')->name('payment.sslcommerz.')->middleware('throttle:60,1')->group(function () {
    Route::post('success', [SslCommerzController::class, 'success'])->name('success');
    Route::post('fail', [SslCommerzController::class, 'fail'])->name('fail');
    Route::post('cancel', [SslCommerzController::class, 'cancel'])->name('cancel');
});
