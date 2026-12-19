<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\Account\AddressController;
use Modules\User\Http\Controllers\Account\DashboardController;
use Modules\User\Http\Controllers\Account\OrderController;
use Modules\User\Http\Controllers\Account\PasswordController;
use Modules\User\Http\Controllers\Account\PhoneVerificationController;
use Modules\User\Http\Controllers\Account\ProfileController;
use Modules\User\Http\Controllers\Admin\CustomerController;

/*
|--------------------------------------------------------------------------
| User module web routes (loaded inside the "web" group)
|--------------------------------------------------------------------------
|
| Customer login / register / password-reset routes stay in routes/web.php (HomeController,
| names login, registration, loginCheck, storRegistration, ...). The legacy user.dashboard
| route now redirects to account.dashboard.
|
| The scaffold Route::resource('user') was removed in phase 00 because its user/{user}
| wildcard collided with user/dashboard and user/logout.
|
*/

// Customer account area.
Route::prefix('account')->name('account.')->middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    Route::get('phone', [PhoneVerificationController::class, 'show'])->name('phone.show');
    Route::post('phone/send', [PhoneVerificationController::class, 'send'])->middleware('throttle:otp')->name('phone.send');
    Route::post('phone/verify', [PhoneVerificationController::class, 'confirm'])->middleware('throttle:otp')->name('phone.verify');

    Route::get('addresses', [AddressController::class, 'index'])->name('addresses.index');
    Route::get('addresses/create', [AddressController::class, 'create'])->name('addresses.create');
    Route::post('addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::get('addresses/{address}/edit', [AddressController::class, 'edit'])->whereNumber('address')->name('addresses.edit');
    Route::put('addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
    Route::post('addresses/{address}/default', [AddressController::class, 'makeDefault'])->whereNumber('address')->name('addresses.default');
    Route::delete('addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('orders/claim', [OrderController::class, 'claim'])->name('orders.claim');
    Route::get('orders/{order}', [OrderController::class, 'show'])->where('order', '[A-Za-z0-9\-]+')->name('orders.show');

    Route::post('logout', [HomeController::class, 'logout'])->name('logout');
});

// Admin: customers list (read-only).
Route::prefix('admin/customers')->name('admin.customers.')
    ->middleware(['auth:admin', 'permission:customers.view,admin'])
    ->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('show');
    });
