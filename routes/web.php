<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

// GET / (name "home") is served by the Storefront module (Modules/Storefront/routes/web.php).

Route::get('login', [HomeController::class, 'login'])->name('login');
Route::post('validate/login', [HomeController::class, 'validateLogin'])->name('loginCheck');
Route::get('/register', [HomeController::class, 'registration'])->name('registration');
Route::post('store/register', [HomeController::class, 'storRegistration'])->middleware('throttle:login')->name('storRegistration');
Route::get('forget/password', [HomeController::class, 'loadForgetMyPass'])->name('forgetMyPass');
Route::post('user/check', [HomeController::class, 'searchUser'])->name('searchUser');
Route::match(['get', 'post'], 'user/load/otp', [HomeController::class, 'userOtpLoad'])->name('userOtpLoad');
Route::post('validate/user/otp', [HomeController::class, 'validateUserOtp'])->name('validateUserOtp');
Route::post('update/user/pass', [HomeController::class, 'updateUserPassword'])->name('updateUserPassword');

// Socialite (reports "not configured" until GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET are set).
Route::get('google/oauth/load', [HomeController::class, 'googleOauthLoad'])->name('googleOauthLoad');
Route::get('google/auth/callback', [HomeController::class, 'googleOauthCallBack'])->name('googleOauthCallBack');

Route::prefix('user')->middleware(['auth'])->controller(HomeController::class)->group(function () {
    // Legacy customer URLs: the dashboard redirects to the account area (account.dashboard).
    Route::get('dashboard', 'dashboard')->name('user.dashboard');
    Route::get('logout', 'logout')->name('user.logout');
});

// Bangla i18n: the "বাংলা / English" toggle (see docs/ai/I18N.md). Plain GET link, works without JS.
Route::get('locale/{locale}', LocaleController::class)
    ->whereIn('locale', array_keys(config('app.supported_locales', ['en' => 'English'])))
    ->middleware('throttle:30,1')
    ->name('locale.switch');
