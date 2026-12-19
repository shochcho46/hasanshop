<?php

use Illuminate\Support\Facades\Route;
use Modules\Role\Http\Controllers\AdminUserController;
use Modules\Role\Http\Controllers\RoleController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::prefix('admin/role/permission')->group(function () {

    Route::middleware(['auth:admin', 'permission:roles.manage,admin'])->group(function () {

        Route::controller(RoleController::class)->group(function () {
            Route::get('role/index', 'roleIndex')->name('admin.roleIndex');
            Route::get('role/create', 'roleCreate')->name('admin.roleCreate');
            Route::post('role/store', 'roleStore')->name('admin.roleStore');
            Route::get('role/{role}/edit', 'roleEdit')->name('admin.roleEdit');
            Route::put('role/{role}/update', 'roleUpdate')->name('admin.roleUpdate');
            Route::delete('role/{role}/delete', 'roleDestroy')->name('admin.roleDestroy');
            Route::get('role/{role}/with/permission', 'roleWithPermission')->name('admin.roleWithPermission');
            Route::put('role/{role}/with/permission/assign', 'roleWithPermissionStore')->name('admin.roleWithPermissionStore');

            Route::get('permission/index', 'permissionIndex')->name('admin.permissionIndex');
            Route::get('permission/create', 'permissionCreate')->name('admin.permissionCreate');
            Route::post('permission/store', 'permissionStore')->name('admin.permissionStore');
            Route::get('permission/{permission}/edit', 'permissionEdit')->name('admin.permissionEdit');
            Route::put('permission/{permission}/update', 'permissionUpdate')->name('admin.permissionUpdate');
            Route::delete('permission/{permission}/delete', 'permissionDestroy')->name('admin.permissionDestroy');

        });

    });

});

// Phase 11: back-office accounts (list, create, edit + role, activate/deactivate).
Route::prefix('admin/admins')->name('admin.admins.')
    ->middleware(['auth:admin', 'permission:roles.manage,admin'])
    ->controller(AdminUserController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{admin}/edit', 'edit')->whereNumber('admin')->name('edit');
        Route::put('{admin}', 'update')->whereNumber('admin')->name('update');
        Route::patch('{admin}/toggle', 'toggle')->whereNumber('admin')->name('toggle');
    });
