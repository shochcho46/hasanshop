<?php

namespace Modules\Report\Services;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Report\Exceptions\ExpenseCategoryInUse;
use Modules\Report\Models\Expense;
use Modules\Report\Models\ExpenseCategory;

/**
 * All writes to expenses and expense categories. Every change invalidates the cached report
 * dashboard (ReportService::flushCache()).
 */
class ExpenseService
{
    public function __construct(private readonly ReportService $reports) {}

    /**
     * @param  array{expense_category_id: int, title: string, amount: string, expense_date: string, description?: ?string}  $data
     */
    public function create(array $data, ?Admin $admin = null, ?UploadedFile $attachment = null): Expense
    {
        $expense = DB::transaction(function () use ($data, $admin) {
            return Expense::query()->create($this->normalise($data) + [
                'created_by_admin_id' => $admin?->getKey(),
            ]);
        });

        if ($attachment !== null) {
            $expense->addMedia($attachment)->toMediaCollection('attachment');
        }

        $this->reports->flushCache();

        return $expense;
    }

    /**
     * @param  array{expense_category_id: int, title: string, amount: string, expense_date: string, description?: ?string}  $data
     */
    public function update(Expense $expense, array $data, ?UploadedFile $attachment = null, bool $removeAttachment = false): Expense
    {
        $expense->fill($this->normalise($data))->save();

        if ($attachment !== null) {
            $expense->addMedia($attachment)->toMediaCollection('attachment'); // singleFile() replaces the old one
        } elseif ($removeAttachment) {
            $expense->clearMediaCollection('attachment');
        }

        $this->reports->flushCache();

        return $expense->refresh();
    }

    /** Soft delete: the row stays for the audit trail but no longer counts in reports. */
    public function delete(Expense $expense): void
    {
        $expense->delete();
        $this->reports->flushCache();
    }

    /** @param array{name: string, is_delivery_expense?: bool, is_active?: bool} $data */
    public function createCategory(array $data): ExpenseCategory
    {
        $category = ExpenseCategory::query()->create([
            'name' => trim($data['name']),
            'slug' => $this->uniqueSlug($data['name']),
            'is_delivery_expense' => (bool) ($data['is_delivery_expense'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->reports->flushCache();

        return $category;
    }

    /** Rename / re-flag. The slug is kept so links and the defaults seeder stay stable. */
    public function updateCategory(ExpenseCategory $category, array $data): ExpenseCategory
    {
        $category->fill([
            'name' => trim($data['name']),
            'is_delivery_expense' => (bool) ($data['is_delivery_expense'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ])->save();

        $this->reports->flushCache();

        return $category;
    }

    /** @throws ExpenseCategoryInUse when any expense (deleted ones included) uses it */
    public function deleteCategory(ExpenseCategory $category): void
    {
        $count = Expense::withTrashed()->where('expense_category_id', $category->id)->count();

        if ($count > 0) {
            throw ExpenseCategoryInUse::for($category->display_name, $count);
        }

        $category->delete();
        $this->reports->flushCache();
    }

    /** @return array<string, mixed> */
    private function normalise(array $data): array
    {
        return [
            'expense_category_id' => (int) $data['expense_category_id'],
            'title' => trim($data['title']),
            'amount' => Money::of((string) $data['amount'])->toDecimal(),
            'expense_date' => $data['expense_date'],
            'description' => isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;

        while (ExpenseCategory::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
