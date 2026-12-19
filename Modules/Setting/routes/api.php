<?php

use Illuminate\Support\Facades\Route;
use Modules\Setting\Http\Controllers\Api\V1\PublicSettingsController;

// Public, non-secret settings (REST API v1, docs/api/v1.md). Name api.v1.settings.public.
// No storefront.open: the app reads the maintenance flag from here.
Route::prefix('v1')->name('v1.')->middleware('throttle:api')->group(function () {
    Route::get('settings/public', PublicSettingsController::class)->name('settings.public');
});
