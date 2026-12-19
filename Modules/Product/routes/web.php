<?php

use Illuminate\Support\Facades\Route;
use Modules\Product\Http\Controllers\Admin\InventoryController;
use Modules\Product\Http\Controllers\Admin\ProductController;
use Modules\Product\Http\Controllers\PlaceholderImageController;

Route::prefix('admin/products')->name('admin.products.')->middleware('auth:admin')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->middleware('permission:products.view,admin')->name('index');
    Route::get('create', [ProductController::class, 'create'])->middleware('permission:products.create,admin')->name('create');
    Route::post('/', [ProductController::class, 'store'])->middleware('permission:products.create,admin')->name('store');
    Route::get('{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.edit,admin')->name('edit');
    Route::put('{product}', [ProductController::class, 'update'])->middleware('permission:products.edit,admin')->name('update');
    Route::patch('{product}/toggle/{field}', [ProductController::class, 'toggle'])
        ->whereIn('field', ['active', 'featured'])
        ->middleware('permission:products.edit,admin')->name('toggle');
    Route::post('{product}/duplicate', [ProductController::class, 'duplicate'])->middleware('permission:products.create,admin')->name('duplicate');
    Route::delete('{product}', [ProductController::class, 'destroy'])->middleware('permission:products.delete,admin')->name('destroy');
});

Route::prefix('admin/inventory')->name('admin.inventory.')->middleware('auth:admin')->group(function () {
    Route::get('/', [InventoryController::class, 'index'])->middleware('permission:inventory.view,admin')->name('index');
    Route::get('{product}/movements', [InventoryController::class, 'movements'])->middleware('permission:inventory.view,admin')->name('movements');
    Route::post('{product}/adjust', [InventoryController::class, 'adjust'])->middleware('permission:inventory.adjust,admin')->name('adjust');
});

// Generated SVG used when a product has no image (public, cacheable).
Route::get('media/placeholder.svg', PlaceholderImageController::class)->name('product.placeholder');
