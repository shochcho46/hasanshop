<?php

namespace Modules\Report\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Modules\Report\Http\Requests\ExpenseIndexRequest;
use Modules\Report\Http\Requests\ExpenseRequest;
use Modules\Report\Models\Expense;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Services\ExpenseService;
use Symfony\Component\HttpFoundation\Response;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    /** admin/expenses: list with category / date / search filters and the filtered total. */
    public function index(ExpenseIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = $this->filtered($filters);

        $total = Money::ofPaisa((int) round((float) (clone $query)->sum(DB::raw('ROUND(amount * 100)'))));
        $count = (clone $query)->count();

        $expenses = $query->with(['category:id,name,is_delivery_expense', 'createdBy:id,name', 'media'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $categories = ExpenseCategory::query()->ordered()->withCount(['expenses' => fn ($q) => $q->withTrashed()])->get();

        return view('report::admin.expenses.index', [
            'expenses' => $expenses,
            'filters' => $filters,
            'total' => $total,
            'count' => $count,
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        return view('report::admin.expenses.form', [
            'expense' => new Expense(['expense_date' => now()]),
            'categories' => ExpenseCategory::query()->active()->ordered()->get(),
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');
        $expense = $this->expenses->create($request->expenseData(), $admin, $request->file('attachment'));

        return redirect()->route('admin.expenses.index')
            ->with(['message' => __('report::expenses.flash.saved', ['title' => $expense->title, 'amount' => money($expense->amount)]), 'alert-type' => 'success']);
    }

    public function edit(Expense $expense): View
    {
        return view('report::admin.expenses.form', [
            'expense' => $expense->load('media'),
            'categories' => ExpenseCategory::query()
                ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $expense->expense_category_id))
                ->ordered()->get(),
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->expenses->update($expense, $request->expenseData(), $request->file('attachment'), $request->boolean('remove_attachment'));

        return redirect()->route('admin.expenses.index')
            ->with(['message' => __('report::expenses.flash.updated', ['title' => $expense->title]), 'alert-type' => 'success']);
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $this->expenses->delete($expense);

        return back()->with(['message' => __('report::expenses.flash.deleted', ['title' => $expense->title]), 'alert-type' => 'success']);
    }

    /** The receipt is on the private disk; only admins with expenses.view can open it. */
    public function attachment(Expense $expense): Response
    {
        $media = $expense->attachment();
        abort_if($media === null, 404);

        return response()->file($media->getPath(), [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.addcslashes($media->file_name, '"\\').'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function filtered(array $filters): Builder
    {
        return Expense::query()
            ->when($filters['category'] ?? null, fn (Builder $q, $id) => $q->where('expense_category_id', (int) $id))
            ->betweenDates($filters['from'] ?? null, $filters['to'] ?? null)
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like));
            });
    }
}
