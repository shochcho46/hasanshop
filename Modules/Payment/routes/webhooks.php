<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\SslCommerzController;

// POST /webhooks/sslcommerz/ipn (SSLCommerz Instant Payment Notification, verified server-side).
Route::post('sslcommerz/ipn', [SslCommerzController::class, 'ipn'])->middleware('throttle:120,1')->name('sslcommerz.ipn');
