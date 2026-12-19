<?php

namespace Modules\Category\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Category\Exceptions\CategoryHasProductsException;
use Modules\Category\Http\Requests\CategoryRequest;
use Modules\Category\Http\Requests\DeleteCategoryRequest;
use Modules\Category\Http\Requests\SortCategoryRequest;
use Modules\Category\Models\Category;
use Modules\Category\Services\CategoryService;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $categories = Category::query()
            ->with('media')
            ->withCount('products')
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('slug', 'like', $like));
            })
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->ordered()
            ->paginate(30)
            ->withQueryString();

        return view('category::admin.index', [
            'categories' => $categories,
            'filters' => $filters,
            'allCategories' => Category::query()->ordered()->get(['id', 'name', 'name_bn']),
        ]);
    }

    public function create(): View
    {
        return view('category::admin.form', ['category' => new Category(['is_active' => true])]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->create($request->categoryData(), $request->file('image'));

        return redirect()->route('admin.categories.index')
            ->with(['message' => __('category::admin.created', ['name' => $category->name]), 'alert-type' => 'success']);
    }

    public function edit(Category $category): View
    {
        return view('category::admin.form', ['category' => $category->load('media')]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->update($category, $request->categoryData(), $request->file('image'), $request->boolean('remove_image'));

        return redirect()->route('admin.categories.index')
            ->with(['message' => __('category::admin.saved', ['name' => $category->name]), 'alert-type' => 'success']);
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category = $this->categories->toggle($category);

        return back()->with([
            'message' => __($category->is_active ? 'category::admin.activated' : 'category::admin.deactivated', ['name' => $category->name]),
            'alert-type' => 'success',
        ]);
    }

    public function sort(SortCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->updateSortOrder($category, (int) $request->validated('sort_order'));

        return back()->with(['message' => __('category::admin.sort_updated', ['name' => $category->name]), 'alert-type' => 'success']);
    }

    public function destroy(DeleteCategoryRequest $request, Category $category): RedirectResponse
    {
        $reassignTo = $request->validated('reassign_to');

        try {
            $moved = $this->categories->delete($category, $reassignTo !== null ? (int) $reassignTo : null);
        } catch (CategoryHasProductsException $e) {
            return back()
                ->withErrors(['reassign_to' => $e->getMessage()])
                ->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        $message = $moved > 0
            ? __('category::admin.deleted_moved', ['name' => $category->name, 'count' => localized_number($moved)])
            : __('category::admin.deleted', ['name' => $category->name]);

        return redirect()->route('admin.categories.index')->with(['message' => $message, 'alert-type' => 'success']);
    }
}
