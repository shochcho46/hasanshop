<?php

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\Api\V1\AddressController;
use Modules\User\Http\Controllers\Api\V1\AuthController;
use Modules\User\Http\Controllers\Api\V1\ProfileController;

/*
 *--------------------------------------------------------------------------
 * User module API routes (REST API v1, docs/api/v1.md)
 *--------------------------------------------------------------------------
 *
 * Loaded inside the "api" group with the "api/" prefix and "api." name prefix, so the names below
 * resolve to api.v1.*. Customer endpoints use Passport (auth:api).
 *
 * Deprecated aliases (kept so the pre-phase-12 app keeps working):
 *   POST api/v1/user/login         -> AuthController@login   (api.v1.user.legacy.login)
 *   GET  api/v1/user/auth/logout   -> AuthController@logout  (api.v1.user.legacy.logout)
 *   GET  api/v1/user/full/detail   -> AuthController@me      (api.v1.user.legacy.detail)
 *
 */

Route::prefix('v1')->name('v1.')->group(function () {
    Route::prefix('auth')->name('auth.')->controller(AuthController::class)->group(function () {
        Route::post('register', 'register')->middleware('throttle:login')->name('register');
        Route::post('login', 'login')->middleware('throttle:login')->name('login');

        Route::middleware(['auth:api', 'throttle:api'])->group(function () {
            Route::post('logout', 'logout')->name('logout');
            Route::get('me', 'me')->name('me');
        });
    });

    Route::middleware(['auth:api', 'throttle:api'])->group(function () {
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');

        Route::get('addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::put('addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
        Route::delete('addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');
    });

    // Deprecated legacy paths (pre phase 00), aliased to the v1 controller.
    Route::prefix('user')->name('user.legacy.')->controller(AuthController::class)->group(function () {
        Route::post('login', 'login')->middleware('throttle:login')->name('login');

        Route::middleware(['auth:api', 'throttle:api'])->group(function () {
            Route::get('auth/logout', 'logout')->name('logout');
            Route::get('full/detail', 'me')->name('detail');
        });
    });
});
