<?php

namespace Modules\Product\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Product\Services\CatalogService;

/**
 * GET api/v1/products (and categories/{id}/products): category_id, q, sort, min_price, max_price, page,
 * per_page (1-50, default 20).
 */
class ProductIndexRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 20;

    public const MAX_PER_PAGE = 50;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', Rule::in(CatalogService::SORTS)],
            'min_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'gte:min_price'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    public function messages(): array
    {
        return ['max_price.gte' => __('product::api.max_price_gte')];
    }

    /**
     * @return array{category?: int|string|null, q?: ?string, sort?: ?string, min_price?: mixed, max_price?: mixed}
     */
    public function filters(): array
    {
        return [
            'category' => $this->validated('category_id'),
            'q' => $this->validated('q'),
            'sort' => $this->validated('sort'),
            'min_price' => $this->validated('min_price'),
            'max_price' => $this->validated('max_price'),
        ];
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::DEFAULT_PER_PAGE);
    }
}
