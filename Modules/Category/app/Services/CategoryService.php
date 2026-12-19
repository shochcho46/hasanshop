<?php

namespace Modules\Category\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Category\Exceptions\CategoryHasProductsException;
use Modules\Category\Models\Category;
use Modules\Product\Services\ProductService;

/**
 * The only writer of the categories table.
 */
class CategoryService
{
    public function __construct(private readonly ProductService $products) {}

    /**
     * @param  array{name: string, slug?: ?string, description?: ?string, is_active?: bool, sort_order?: ?int}  $data
     */
    public function create(array $data, ?UploadedFile $image = null): Category
    {
        $category = DB::transaction(function () use ($data) {
            $category = new Category;
            $category->fill($this->attributes($data));
            $category->slug = $this->uniqueSlug(filled($data['slug'] ?? null) ? $data['slug'] : $data['name']);
            $category->sort_order = $data['sort_order'] ?? ((int) Category::withTrashed()->max('sort_order') + 1);
            $category->save();

            return $category;
        });

        if ($image) {
            $category->addMedia($image)->toMediaCollection('image');
        }

        return $category;
    }

    /**
     * @param  array{name?: string, slug?: ?string, description?: ?string, is_active?: bool, sort_order?: ?int}  $data
     */
    public function update(Category $category, array $data, ?UploadedFile $image = null, bool $removeImage = false): Category
    {
        $category->fill($this->attributes($data));

        if (array_key_exists('slug', $data) && filled($data['slug']) && $data['slug'] !== $category->getOriginal('slug')) {
            $category->slug = $this->uniqueSlug($data['slug'], $category->id);
        }

        if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
            $category->sort_order = (int) $data['sort_order'];
        }

        $category->save();

        if ($image) {
            $category->addMedia($image)->toMediaCollection('image');
        } elseif ($removeImage) {
            $category->clearMediaCollection('image');
        }

        return $category;
    }

    public function toggle(Category $category): Category
    {
        $category->is_active = ! $category->is_active;
        $category->save();

        return $category;
    }

    public function updateSortOrder(Category $category, int $sortOrder): Category
    {
        $category->sort_order = $sortOrder;
        $category->save();

        return $category;
    }

    /**
     * Soft-delete a category. When it still has products, $reassignTo (another category id) is required;
     * every product (including trashed ones) is moved there first, in the same transaction.
     *
     * @return int number of products moved
     *
     * @throws CategoryHasProductsException
     */
    public function delete(Category $category, ?int $reassignTo = null): int
    {
        return DB::transaction(function () use ($category, $reassignTo) {
            $count = $category->products()->count();
            $moved = 0;

            if ($reassignTo !== null) {
                if ($reassignTo === $category->id) {
                    throw new InvalidArgumentException('Products cannot be moved to the category being deleted.');
                }

                $target = Category::query()->find($reassignTo);

                if (! $target) {
                    throw new InvalidArgumentException('The target category does not exist.');
                }

                $moved = $this->products->reassignCategory($category->id, $target->id);
            } elseif ($count > 0) {
                throw new CategoryHasProductsException($count);
            }

            $category->delete();

            return $moved;
        });
    }

    public function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'category';
        $base = Str::limit($base, 140, '');
        $slug = $base;
        $i = 2;

        while (Category::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function attributes(array $data): array
    {
        return collect($data)
            ->only(['name', 'description', 'name_bn', 'description_bn', 'is_active'])
            ->all();
    }
}
