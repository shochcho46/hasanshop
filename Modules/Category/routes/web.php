<?php

use Illuminate\Support\Facades\Route;
use Modules\Category\Http\Controllers\Admin\CategoryController;

Route::prefix('admin/categories')->name('admin.categories.')->middleware('auth:admin')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->middleware('permission:categories.view,admin')->name('index');
    Route::get('create', [CategoryController::class, 'create'])->middleware('permission:categories.create,admin')->name('create');
    Route::post('/', [CategoryController::class, 'store'])->middleware('permission:categories.create,admin')->name('store');
    Route::get('{category}/edit', [CategoryController::class, 'edit'])->middleware('permission:categories.edit,admin')->name('edit');
    Route::put('{category}', [CategoryController::class, 'update'])->middleware('permission:categories.edit,admin')->name('update');
    Route::patch('{category}/toggle', [CategoryController::class, 'toggle'])->middleware('permission:categories.edit,admin')->name('toggle');
    Route::patch('{category}/sort', [CategoryController::class, 'sort'])->middleware('permission:categories.edit,admin')->name('sort');
    Route::delete('{category}', [CategoryController::class, 'destroy'])->middleware('permission:categories.delete,admin')->name('destroy');
});
