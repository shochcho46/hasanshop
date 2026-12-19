<?php

use Illuminate\Support\Facades\Route;
use Modules\Setting\Http\Controllers\Admin\SettingController;
use Modules\Setting\Support\SettingSchema;

Route::prefix('admin/settings')->name('admin.settings.')->middleware('auth:admin')->group(function () {
    Route::get('/', [SettingController::class, 'index'])
        ->middleware('permission:settings.view,admin')
        ->name('index');

    Route::get('{group}', [SettingController::class, 'edit'])
        ->whereIn('group', SettingSchema::groups())
        ->middleware('permission:settings.view,admin')
        ->name('edit');

    Route::put('{group}', [SettingController::class, 'update'])
        ->whereIn('group', SettingSchema::groups())
        ->middleware('permission:settings.edit,admin')
        ->name('update');
});
