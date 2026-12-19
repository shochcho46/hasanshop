<?php

namespace Modules\Product\Services;

use App\Support\Money;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Models\Product;

/**
 * The only writer of the products table (stock goes through InventoryService).
 */
class ProductService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CatalogService $catalog,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated product fields; stock_quantity (optional) becomes the initial movement
     * @param  array<int, UploadedFile>  $gallery
     */
    public function create(array $data, ?UploadedFile $mainImage = null, array $gallery = [], ?Authenticatable $actor = null): Product
    {
        $this->assertPrices($data);

        $product = DB::transaction(function () use ($data, $actor) {
            $product = new Product;
            $product->fill($this->attributes($data));
            $product->cost_price = Money::from(isset($data['cost_price']) ? (string) $data['cost_price'] : null)->toDecimal();
            $product->slug = $this->uniqueSlug(filled($data['slug'] ?? null) ? $data['slug'] : $data['name']);
            $product->stock_quantity = 0;
            $product->save();

            $initial = (int) ($data['stock_quantity'] ?? 0);

            if ($initial > 0) {
                $this->inventory->adjust($product, $initial, InventoryMovementType::Initial, null, 'Initial stock', $actor);
            }

            return $product;
        });

        $this->syncMedia($product, $mainImage, $gallery);

        return $product->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $gallery  new gallery images to append
     * @param  array<int, int>  $removeGalleryIds  media ids of gallery images to delete
     */
    public function update(
        Product $product,
        array $data,
        ?UploadedFile $mainImage = null,
        array $gallery = [],
        bool $removeMainImage = false,
        array $removeGalleryIds = [],
        ?Authenticatable $actor = null,
    ): Product {
        $this->assertPrices(array_merge($product->only(['regular_price', 'selling_price']), $data));

        DB::transaction(function () use ($product, $data, $actor) {
            $product->fill($this->attributes($data));

            if (array_key_exists('cost_price', $data)) {
                $product->cost_price = Money::from(isset($data['cost_price']) ? (string) $data['cost_price'] : null)->toDecimal();
            }

            if (filled($data['slug'] ?? null) && $data['slug'] !== $product->getOriginal('slug')) {
                $product->slug = $this->uniqueSlug($data['slug'], $product->id);
            }

            $product->save();

            // Editing the quantity on the form records a correction movement for the difference.
            if (array_key_exists('stock_quantity', $data) && $data['stock_quantity'] !== null) {
                $current = (int) Product::whereKey($product->id)->value('stock_quantity');
                $delta = (int) $data['stock_quantity'] - $current;

                if ($delta !== 0) {
                    $this->inventory->adjust($product, $delta, InventoryMovementType::Correction, null, 'Quantity edited on the product form', $actor);
                }
            }
        });

        if ($removeMainImage && ! $mainImage) {
            $product->clearMediaCollection('main');
        }

        if ($removeGalleryIds !== []) {
            $product->media()
                ->where('collection_name', 'gallery')
                ->whereIn('id', $removeGalleryIds)
                ->get()
                ->each->delete();
        }

        $this->syncMedia($product, $mainImage, $gallery);

        return $product->refresh();
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    /**
     * Flip is_active or is_featured.
     */
    public function toggle(Product $product, string $field): Product
    {
        if (! in_array($field, ['is_active', 'is_featured'], true)) {
            throw new InvalidArgumentException("Field [{$field}] cannot be toggled.");
        }

        $product->{$field} = ! $product->{$field};
        $product->save();

        return $product;
    }

    /**
     * Copy a product as an inactive draft with zero stock and no SKU. The main image is copied too.
     */
    public function duplicate(Product $product): Product
    {
        $copy = DB::transaction(function () use ($product) {
            $copy = $product->replicate(['slug', 'sku', 'stock_quantity', 'sold_count', 'views']);
            $copy->name = Str::limit($product->name.' (copy)', 200, '');
            $copy->slug = $this->uniqueSlug($copy->name);
            $copy->sku = null;
            $copy->stock_quantity = 0;
            $copy->sold_count = 0;
            $copy->views = 0;
            $copy->is_active = false;
            $copy->is_featured = false;
            $copy->save();

            return $copy;
        });

        $main = $product->getFirstMedia('main');

        if ($main) {
            $main->copy($copy, 'main');
        }

        $this->catalog->flushCache();

        return $copy;
    }

    /**
     * Move every product (including soft-deleted ones) from one category to another.
     * Used by CategoryService when a category is deleted with a reassignment target.
     */
    public function reassignCategory(int $fromCategoryId, int $toCategoryId): int
    {
        $moved = Product::withTrashed()
            ->where('category_id', $fromCategoryId)
            ->update(['category_id' => $toCategoryId, 'updated_at' => now()]);

        $this->catalog->flushCache();

        return $moved;
    }

    /**
     * Popularity counters, for the Order module (sale on placement, reversal on cancel).
     */
    public function incrementSoldCount(Product|int $product, int $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        Product::withTrashed()->whereKey($product instanceof Product ? $product->id : $product)->increment('sold_count', $quantity);
    }

    public function decrementSoldCount(Product|int $product, int $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        $id = $product instanceof Product ? $product->id : $product;

        // Never below zero.
        Product::withTrashed()->whereKey($id)->where('sold_count', '>=', $quantity)->decrement('sold_count', $quantity);
        Product::withTrashed()->whereKey($id)->where('sold_count', '<', $quantity)->update(['sold_count' => 0]);
    }

    public function incrementViews(Product $product): void
    {
        Product::whereKey($product->id)->increment('views');
    }

    public function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($source) ?: 'product', 200, '');
        $slug = $base;
        $i = 2;

        while (Product::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /**
     * @param  array<int, UploadedFile>  $gallery
     */
    private function syncMedia(Product $product, ?UploadedFile $mainImage, array $gallery): void
    {
        if ($mainImage) {
            $product->addMedia($mainImage)->toMediaCollection('main');
        }

        foreach ($gallery as $file) {
            if ($file instanceof UploadedFile) {
                $product->addMedia($file)->toMediaCollection('gallery');
            }
        }

        $this->catalog->flushCache();
    }

    private function assertPrices(array $data): void
    {
        if (! isset($data['regular_price'], $data['selling_price'])) {
            throw new InvalidArgumentException(__('product::admin.prices_required'));
        }

        $regular = Money::of((string) $data['regular_price']);
        $selling = Money::of((string) $data['selling_price']);

        if ($regular->isNegative() || $selling->isNegative()) {
            throw new InvalidArgumentException(__('product::admin.prices_negative'));
        }

        if ($selling->greaterThan($regular)) {
            throw new InvalidArgumentException(__('product::admin.selling_gt_regular'));
        }
    }

    private function attributes(array $data): array
    {
        $attributes = collect($data)->only([
            'category_id', 'name', 'sku', 'short_description', 'description',
            'name_bn', 'short_description_bn', 'description_bn',
            'regular_price', 'selling_price', 'track_stock', 'low_stock_threshold', 'is_active', 'is_featured',
        ])->all();

        foreach (['regular_price', 'selling_price'] as $key) {
            if (array_key_exists($key, $attributes)) {
                $attributes[$key] = Money::of((string) $attributes[$key])->toDecimal();
            }
        }

        if (array_key_exists('sku', $attributes) && blank($attributes['sku'])) {
            $attributes['sku'] = null;
        }

        return $attributes;
    }
}
