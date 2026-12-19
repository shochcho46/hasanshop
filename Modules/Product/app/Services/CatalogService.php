<?php

namespace Modules\Product\Services;

use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Category\Models\Category;
use Modules\Product\Models\Product;
use Throwable;

/**
 * Public, read-only catalog queries for the storefront and the API.
 * Only active products in active, non-deleted categories are returned; category and media are eager-loaded.
 *
 * Home sections are cached for 10 minutes as ordered id lists under a version key; any product or
 * category save bumps the version (flushCache), so no cache tags are needed.
 */
class CatalogService
{
    public const SORTS = ['latest', 'price_asc', 'price_desc', 'popular'];

    public const CACHE_TTL_SECONDS = 600;

    private const VERSION_KEY = 'catalog.cache_version';

    public function query(): Builder
    {
        return Product::query()->visible()->with(['category', 'media']);
    }

    /**
     * @param  array{category?: int|string|null, q?: ?string, sort?: ?string, min_price?: mixed, max_price?: mixed}  $filters
     */
    public function forListing(array $filters = [], int $perPage = 24): LengthAwarePaginator
    {
        $query = $this->query();

        if (filled($filters['category'] ?? null)) {
            $category = $filters['category'];
            $query->whereHas('category', fn (Builder $q) => is_numeric($category)
                ? $q->whereKey((int) $category)
                : $q->where('slug', (string) $category));
        }

        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes(trim((string) $filters['q']), '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('name', 'like', $term)
                ->orWhere('sku', 'like', $term)
                ->orWhere('short_description', 'like', $term)
                // Bangla i18n: Bangla names and short descriptions are searchable too.
                ->orWhere('name_bn', 'like', $term)
                ->orWhere('short_description_bn', 'like', $term));
        }

        if (($min = $this->priceFilter($filters['min_price'] ?? null)) !== null) {
            $query->where('selling_price', '>=', $min);
        }

        if (($max = $this->priceFilter($filters['max_price'] ?? null)) !== null) {
            $query->where('selling_price', '<=', $max);
        }

        $this->applySort($query, $filters['sort'] ?? 'latest');

        return $query->paginate($perPage)->withQueryString();
    }

    public function featured(int $limit = 8): Collection
    {
        return $this->section('featured', $limit, fn (Builder $q) => $q->where('is_featured', true)->latest()->orderByDesc('id'));
    }

    public function latest(int $limit = 8): Collection
    {
        return $this->section('latest', $limit, fn (Builder $q) => $q->latest()->orderByDesc('id'));
    }

    public function bestSelling(int $limit = 8): Collection
    {
        return $this->section('best_selling', $limit, fn (Builder $q) => $q->where('sold_count', '>', 0)->orderByDesc('sold_count')->orderByDesc('id'));
    }

    public function discounted(int $limit = 8): Collection
    {
        return $this->section('discounted', $limit, fn (Builder $q) => $q
            ->whereColumn('selling_price', '<', 'regular_price')
            ->orderByRaw('(regular_price - selling_price) * 1.0 / regular_price DESC')
            ->orderByDesc('id'));
    }

    /**
     * Active categories (ordered) with their count of visible products.
     */
    public function categories(): Collection
    {
        return Category::query()->active()->ordered()->with('media')
            ->withCount(['products' => fn (Builder $q) => $q->where('is_active', true)])
            ->get();
    }

    public function findActiveBySlugOrId(int|string $value): ?Product
    {
        $query = $this->query()->with(['media']);

        return is_int($value) || ctype_digit((string) $value)
            ? $query->where(fn (Builder $q) => $q->whereKey((int) $value)->orWhere('slug', (string) $value))->first()
            : $query->where('slug', $value)->first();
    }

    public function flushCache(): void
    {
        try {
            Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 0) + 1);
        } catch (Throwable) {
            // Cache store unavailable (e.g. database cache table missing): nothing to bust.
        }
    }

    private function section(string $name, int $limit, callable $scope): Collection
    {
        $limit = max(1, min($limit, 48));

        $fetchIds = function () use ($scope, $limit) {
            $query = Product::query()->visible()->select('products.id');
            $scope($query);

            return $query->limit($limit)->pluck('id')->all();
        };

        try {
            $version = (int) Cache::get(self::VERSION_KEY, 0);
            $ids = Cache::remember("catalog.section.{$name}.{$limit}.v{$version}", self::CACHE_TTL_SECONDS, $fetchIds);
        } catch (Throwable) {
            $ids = $fetchIds();
        }

        if ($ids === []) {
            return new Collection;
        }

        // Re-check visibility so a product deactivated since caching never leaks.
        $products = $this->query()->whereIn('products.id', $ids)->get()->keyBy('id');

        return new Collection(array_values(array_filter(array_map(fn ($id) => $products->get($id), $ids))));
    }

    private function applySort(Builder $query, ?string $sort): void
    {
        match (in_array($sort, self::SORTS, true) ? $sort : 'latest') {
            'price_asc' => $query->orderBy('selling_price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('selling_price')->orderByDesc('id'),
            'popular' => $query->orderByDesc('sold_count')->orderByDesc('id'),
            default => $query->latest()->orderByDesc('id'),
        };
    }

    private function priceFilter(mixed $value): ?string
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $string = is_string($value) ? trim($value) : (string) $value;

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $string)) {
            return null;
        }

        return Money::of($string)->toDecimal();
    }
}
