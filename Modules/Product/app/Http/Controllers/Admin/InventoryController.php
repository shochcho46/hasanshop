<?php

namespace Modules\Product\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Category\Models\Category;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Exceptions\InsufficientStockException;
use Modules\Product\Http\Requests\AdjustStockRequest;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'stock' => ['nullable', 'in:in_stock,low_stock,out_of_stock,untracked'],
        ]);

        $products = Product::query()
            ->with(['category', 'media'])
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like));
            })
            ->when($filters['category'] ?? null, fn (Builder $q, $id) => $q->where('category_id', $id))
            ->when($filters['stock'] ?? null, fn (Builder $q, string $state) => $q->stockState($state))
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('product::admin.inventory.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => Category::query()->ordered()->get(['id', 'name', 'name_bn']),
            'inventoryEnabled' => $this->inventory->globallyEnabled(),
            'counts' => [
                'low_stock' => Product::query()->stockState('low_stock')->count(),
                'out_of_stock' => Product::query()->stockState('out_of_stock')->count(),
                'untracked' => Product::query()->stockState('untracked')->count(),
            ],
        ]);
    }

    public function movements(Product $product): View
    {
        return view('product::admin.inventory.movements', [
            'product' => $product->load('category'),
            'movements' => $product->movements()->with('createdBy')->paginate(30),
            'inventoryEnabled' => $this->inventory->globallyEnabled(),
        ]);
    }

    public function adjust(AdjustStockRequest $request, Product $product): RedirectResponse
    {
        try {
            $movement = $this->inventory->adjust(
                $product,
                (int) $request->validated('quantity'),
                InventoryMovementType::from($request->validated('type') ?? 'adjustment'),
                null,
                $request->validated('reason'),
                $request->user('admin'),
            );
        } catch (InsufficientStockException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()])
                ->with(['message' => $e->getMessage(), 'alert-type' => 'error', 'adjust_product' => $product->id]);
        }

        return back()->with([
            'message' => __('product::inventory.adjusted', ['name' => $product->name, 'stock' => localized_number($movement->stock_after)]),
            'alert-type' => 'success',
        ]);
    }
}
