<?php

namespace Modules\Report\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Modules\Report\Exceptions\ExpenseCategoryInUse;
use Modules\Report\Http\Requests\ExpenseCategoryRequest;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Services\ExpenseService;

/** Inline category management on the expenses page (add / rename modal, delete when unused). */
class ExpenseCategoryController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function store(ExpenseCategoryRequest $request): RedirectResponse
    {
        $category = $this->expenses->createCategory($request->validated());

        return back()->with(['message' => __('report::expenses.flash.category_added', ['name' => $category->display_name]), 'alert-type' => 'success']);
    }

    public function update(ExpenseCategoryRequest $request, ExpenseCategory $category): RedirectResponse
    {
        $this->expenses->updateCategory($category, $request->validated());

        return back()->with(['message' => __('report::expenses.flash.category_saved', ['name' => $category->display_name]), 'alert-type' => 'success']);
    }

    public function destroy(ExpenseCategory $category): RedirectResponse
    {
        try {
            $this->expenses->deleteCategory($category);
        } catch (ExpenseCategoryInUse $e) {
            return back()->withErrors(['category' => $e->getMessage()], 'expenseCategory')
                ->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        return back()->with(['message' => __('report::expenses.flash.category_deleted', ['name' => $category->display_name]), 'alert-type' => 'success']);
    }
}
