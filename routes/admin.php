<?php

use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;

// Admin sign-in, OTP and password reset (public, throttled in AdminController) plus the dashboard.
// Every module's admin pages live in Modules/<Name>/routes/web.php under admin/<module>.
Route::prefix('admin')->group(function () {
    Route::controller(AdminController::class)->group(function () {
        Route::get('login', 'adminLogin')->name('adminLogin');
        Route::get('load/forgetpass', 'loadForgetMyPass')->name('loadForgetMyPass');
        Route::post('find/user', 'findUser')->name('findUser');
        Route::post('validate/login', 'adminValidateLogin')->name('adminValidateLogin');
        Route::post('update/password', 'updatePassword')->name('updatePassword');
        Route::post('validate/otp', 'validateOtp')->name('validateOtp');
    });
    Route::match(['get', 'post'], 'load/otp', [AdminController::class, 'otpLoad'])->name('otpLoad');

    Route::middleware(['auth:admin'])->controller(AdminController::class)->group(function () {
        Route::get('dashboard', 'dashboard')->middleware('permission:dashboard.view,admin')->name('admin.dashboard');
        // Any signed-in admin may sign out, whatever their permissions.
        Route::get('logout', 'logout')->name('admin.logout');
    });
});
