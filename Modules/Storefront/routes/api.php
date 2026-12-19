<?php

use Illuminate\Support\Facades\Route;
use Modules\Storefront\Http\Controllers\Api\V1\HomeController;

// The app's home screen (REST API v1, docs/api/v1.md). Name api.v1.home.
Route::prefix('v1')->name('v1.')->middleware(['storefront.open', 'throttle:api'])->group(function () {
    Route::get('home', HomeController::class)->name('home');
});
