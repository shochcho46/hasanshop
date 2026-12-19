<?php

namespace Modules\Product\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Modules\Category\Models\Category;
use Modules\Product\Http\Requests\ProductRequest;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;
use Modules\Product\Services\ProductService;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
        private readonly InventoryService $inventory,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,inactive,featured'],
            'stock' => ['nullable', 'in:in_stock,low_stock,out_of_stock,untracked'],
        ]);

        $products = Product::query()
            ->with(['category', 'media'])
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like));
            })
            ->when($filters['category'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->when(($filters['status'] ?? null) === 'featured', fn (Builder $q) => $q->where('is_featured', true))
            ->when($filters['stock'] ?? null, fn (Builder $q, string $state) => $q->stockState($state))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('product::admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->ordered()->get(['id', 'name', 'name_bn']),
            'filters' => $filters,
            'inventoryEnabled' => $this->inventory->globallyEnabled(),
            'selectedCategory' => isset($filters['category']) ? Category::withTrashed()->find($filters['category']) : null,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product([
            'is_active' => true,
            'is_featured' => false,
            'track_stock' => true,
            'category_id' => request()->integer('category') ?: null,
        ]));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        try {
            $product = $this->products->create(
                $request->productData(),
                $request->file('main_image'),
                $request->file('gallery', []),
                $request->user('admin'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['selling_price' => $e->getMessage()]);
        }

        return redirect()->route('admin.products.index')
            ->with(['message' => __('product::admin.created', ['name' => $product->name]), 'alert-type' => 'success']);
    }

    public function edit(Product $product): View
    {
        $product->load(['category', 'media']);

        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        try {
            $this->products->update(
                $product,
                $request->productData(),
                $request->file('main_image'),
                $request->file('gallery', []),
                $request->boolean('remove_main_image'),
                array_map('intval', $request->input('remove_gallery', [])),
                $request->user('admin'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['selling_price' => $e->getMessage()]);
        }

        return redirect()->route('admin.products.edit', $product)
            ->with(['message' => __('product::admin.saved'), 'alert-type' => 'success']);
    }

    public function toggle(Product $product, string $field): RedirectResponse
    {
        $product = $this->products->toggle($product, $field === 'featured' ? 'is_featured' : 'is_active');
        $key = $field === 'featured'
            ? ($product->is_featured ? 'featured_on' : 'featured_off')
            : ($product->is_active ? 'activated' : 'deactivated');

        return back()->with(['message' => __("product::admin.{$key}", ['name' => $product->name]), 'alert-type' => 'success']);
    }

    public function duplicate(Product $product): RedirectResponse
    {
        $copy = $this->products->duplicate($product);

        return redirect()->route('admin.products.edit', $copy)
            ->with(['message' => __('product::admin.duplicated'), 'alert-type' => 'success']);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->delete($product);

        return redirect()->route('admin.products.index')
            ->with(['message' => __('product::admin.deleted', ['name' => $product->name]), 'alert-type' => 'success']);
    }

    private function form(Product $product): View
    {
        $categories = Category::query()->ordered()->get(['id', 'name', 'name_bn', 'is_active']);

        if ($product->category_id && ! $categories->contains('id', $product->category_id)) {
            $current = Category::withTrashed()->find($product->category_id, ['id', 'name', 'name_bn', 'is_active']);
            if ($current) {
                $categories->prepend($current);
            }
        }

        return view('product::admin.products.form', [
            'product' => $product,
            'categories' => $categories,
            'inventoryEnabled' => $this->inventory->globallyEnabled(),
            'defaultLowStock' => (int) setting('inventory.low_stock_threshold', 5),
        ]);
    }
}
