<?php

use Illuminate\Support\Facades\Route;
use Modules\Report\Http\Controllers\Admin\ExpenseCategoryController;
use Modules\Report\Http\Controllers\Admin\ExpenseController;
use Modules\Report\Http\Controllers\Admin\ReportController;

Route::prefix('admin/expenses')->name('admin.expenses.')->middleware('auth:admin')->group(function () {
    Route::get('/', [ExpenseController::class, 'index'])->middleware('permission:expenses.view,admin')->name('index');
    Route::get('create', [ExpenseController::class, 'create'])->middleware('permission:expenses.create,admin')->name('create');
    Route::post('/', [ExpenseController::class, 'store'])->middleware('permission:expenses.create,admin')->name('store');
    Route::get('{expense}/edit', [ExpenseController::class, 'edit'])->whereNumber('expense')->middleware('permission:expenses.edit,admin')->name('edit');
    Route::put('{expense}', [ExpenseController::class, 'update'])->whereNumber('expense')->middleware('permission:expenses.edit,admin')->name('update');
    Route::delete('{expense}', [ExpenseController::class, 'destroy'])->whereNumber('expense')->middleware('permission:expenses.delete,admin')->name('destroy');
    Route::get('{expense}/attachment', [ExpenseController::class, 'attachment'])->whereNumber('expense')->middleware('permission:expenses.view,admin')->name('attachment');

    Route::post('categories', [ExpenseCategoryController::class, 'store'])->middleware('permission:expenses.create,admin')->name('categories.store');
    Route::put('categories/{category}', [ExpenseCategoryController::class, 'update'])->whereNumber('category')->middleware('permission:expenses.edit,admin')->name('categories.update');
    Route::delete('categories/{category}', [ExpenseCategoryController::class, 'destroy'])->whereNumber('category')->middleware('permission:expenses.delete,admin')->name('categories.destroy');
});

Route::prefix('admin/reports')->name('admin.reports.')->middleware('auth:admin')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->middleware('permission:reports.view,admin')->name('index');
    Route::get('export/{report}', [ReportController::class, 'export'])
        ->where('report', 'summary|sales|products|categories|payments|outstanding|delivery|status|expenses')
        ->middleware('permission:reports.export,admin')
        ->name('export');
});
