<?php

namespace Modules\Storefront\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Product\Services\CatalogService;

/**
 * Listing filters for /shop, /category/{slug} and /search. Invalid values are dropped instead of failing,
 * so a hand-edited URL still shows products.
 */
class ShopFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['q', 'sort', 'min_price', 'max_price', 'category'] as $key) {
            $value = $this->query($key);
            $clean[$key] = is_string($value) ? trim($value) : null;
        }

        $this->merge($clean);
    }

    /** Nothing is rejected up front: filters() drops invalid values instead. */
    public function rules(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    public function filterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(CatalogService::SORTS)],
            'min_price' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'max_price' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'category' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * Validated filters; anything invalid is ignored.
     *
     * @return array{q: ?string, sort: string, min_price: ?string, max_price: ?string, category: ?string}
     */
    public function filters(): array
    {
        $validator = validator($this->only(array_keys($this->filterRules())), $this->filterRules());
        $errors = $validator->errors();
        $value = fn (string $key) => $errors->has($key) || blank($this->input($key)) ? null : (string) $this->input($key);

        return [
            'q' => $value('q'),
            'sort' => $value('sort') ?? 'latest',
            'min_price' => $value('min_price'),
            'max_price' => $value('max_price'),
            'category' => $value('category'),
        ];
    }
}
