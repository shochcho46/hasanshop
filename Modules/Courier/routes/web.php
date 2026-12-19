<?php

use Illuminate\Support\Facades\Route;
use Modules\Courier\Http\Controllers\Admin\BulkBookingController;
use Modules\Courier\Http\Controllers\Admin\CourierAccountController;
use Modules\Courier\Http\Controllers\Admin\CourierConnectionController;
use Modules\Courier\Http\Controllers\Admin\CourierDashboardController;
use Modules\Courier\Http\Controllers\Admin\CourierToolsController;
use Modules\Courier\Http\Controllers\Admin\OrderShipmentController;
use Modules\Courier\Http\Controllers\Admin\PayoutController;
use Modules\Courier\Http\Controllers\Admin\PickupController;
use Modules\Courier\Http\Controllers\Admin\ReturnRequestController;
use Modules\Courier\Http\Controllers\Admin\ShipmentController;

Route::prefix('admin/courier')->name('admin.courier.')->middleware('auth:admin')->group(function () {
    Route::get('/', [ShipmentController::class, 'index'])->middleware('permission:courier.view,admin')->name('index');
    Route::get('shipments/{shipment}', [ShipmentController::class, 'show'])->middleware('permission:courier.view,admin')->name('show');
    Route::post('shipments/{shipment}/refresh', [ShipmentController::class, 'refresh'])->middleware('permission:courier.sync,admin')->name('refresh');
    Route::get('shipments/{shipment}/tracking', [CourierToolsController::class, 'tracking'])->middleware('permission:courier.view,admin')->name('tracking');
    Route::get('shipments/{shipment}/return-status', [CourierToolsController::class, 'returnStatus'])->middleware('permission:courier.view,admin')->name('return-status');

    Route::post('orders/{order}/book', [OrderShipmentController::class, 'book'])->middleware('permission:courier.book,admin')->name('book');
    Route::post('orders/{order}/retry', [OrderShipmentController::class, 'retry'])->middleware('permission:courier.book,admin')->name('retry');
    Route::post('orders/{order}/manual', [OrderShipmentController::class, 'manual'])->middleware('permission:courier.book,admin')->name('manual');

    Route::post('test-connection', [CourierConnectionController::class, 'test'])->middleware('permission:courier.view,admin')->name('test-connection');

    // Courier accounts (each courier company login with its own keys).
    Route::get('accounts', [CourierAccountController::class, 'index'])->middleware('permission:courier.view,admin')->name('accounts.index');
    Route::middleware('permission:settings.edit,admin')->group(function () {
        Route::get('accounts/create', [CourierAccountController::class, 'create'])->name('accounts.create');
        Route::post('accounts', [CourierAccountController::class, 'store'])->name('accounts.store');
        Route::post('accounts/import', [CourierAccountController::class, 'import'])->name('accounts.import');
        Route::get('accounts/{account}/edit', [CourierAccountController::class, 'edit'])->name('accounts.edit');
        Route::put('accounts/{account}', [CourierAccountController::class, 'update'])->name('accounts.update');
        Route::delete('accounts/{account}', [CourierAccountController::class, 'destroy'])->name('accounts.destroy');
        Route::post('accounts/{account}/default', [CourierAccountController::class, 'makeDefault'])->name('accounts.default');
        Route::post('accounts/{account}/token', [CourierAccountController::class, 'regenerateToken'])->name('accounts.token');
    });
    Route::post('accounts/{account}/test', [CourierAccountController::class, 'test'])->middleware('permission:courier.view,admin')->name('accounts.test');

    // Live courier tools (?account=ID selects the account; default otherwise).
    Route::get('dashboard', [CourierDashboardController::class, 'index'])->middleware('permission:courier.view,admin')->name('dashboard');
    Route::get('parcels/{state}', [CourierDashboardController::class, 'parcels'])->middleware('permission:courier.view,admin')
        ->where('state', '[A-Za-z0-9_\-]+')->name('parcels');
    Route::get('fraud-check', [CourierToolsController::class, 'fraud'])->middleware('permission:courier.view,admin')->name('fraud');
    Route::get('delivery-areas', [CourierToolsController::class, 'policeStations'])->middleware('permission:courier.view,admin')->name('police-stations');

    Route::get('bulk', [BulkBookingController::class, 'index'])->middleware('permission:courier.book,admin')->name('bulk.index');
    Route::post('bulk', [BulkBookingController::class, 'store'])->middleware('permission:courier.book,admin')->name('bulk.store');

    Route::get('pickups/create', [PickupController::class, 'create'])->middleware('permission:courier.book,admin')->name('pickups.create');
    Route::post('pickups', [PickupController::class, 'store'])->middleware('permission:courier.book,admin')->name('pickups.store');

    Route::get('returns', [ReturnRequestController::class, 'index'])->middleware('permission:courier.view,admin')->name('returns.index');
    Route::get('returns/create', [ReturnRequestController::class, 'create'])->middleware('permission:courier.book,admin')->name('returns.create');
    Route::post('returns', [ReturnRequestController::class, 'store'])->middleware('permission:courier.book,admin')->name('returns.store');
    Route::get('returns/{id}', [ReturnRequestController::class, 'show'])->middleware('permission:courier.view,admin')
        ->where('id', '[A-Za-z0-9_\-]+')->name('returns.show');

    Route::get('payouts', [PayoutController::class, 'index'])->middleware('permission:payments.view,admin')->name('payouts.index');
    Route::get('payouts/{id}', [PayoutController::class, 'show'])->middleware('permission:payments.view,admin')
        ->where('id', '[A-Za-z0-9_\-]+')->name('payouts.show');
});
