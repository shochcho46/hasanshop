<?php

namespace Modules\Product\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Product\Models\Product;

/**
 * Shared by create and edit (the product form is the same page).
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks products.create / products.edit
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['sku', 'cost_price', 'low_stock_threshold', 'slug'] as $key) {
            if ($this->has($key) && is_string($this->input($key)) && trim($this->input($key)) === '') {
                $merge[$key] = null;
            }
        }

        foreach (['regular_price', 'selling_price', 'cost_price'] as $key) {
            if (is_string($this->input($key))) {
                $merge[$key] = str_replace(',', '', trim($this->input($key)));
            }
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $ignore = $product?->id;

        return [
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'alpha_dash:ascii'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($ignore)],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:65000'],
            // Bangla i18n: optional Bangla content.
            'name_bn' => ['nullable', 'string', 'max:200'],
            'short_description_bn' => ['nullable', 'string', 'max:1000'],
            'description_bn' => ['nullable', 'string', 'max:65000'],
            'regular_price' => ['required', 'numeric', 'min:0', 'max:9999999999', 'decimal:0,2'],
            'selling_price' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'lte:regular_price'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999', 'decimal:0,2'],
            'track_stock' => ['sometimes', 'boolean'],
            'stock_quantity' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'main_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_main_image' => ['sometimes', 'boolean'],
            'gallery' => ['nullable', 'array', 'max:12'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'selling_price.lte' => __('product::admin.selling_lte_regular'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name_bn' => __('product::admin.name_bn'),
            'short_description_bn' => __('product::admin.short_description_bn'),
            'description_bn' => __('product::admin.description_bn'),
        ];
    }

    /**
     * Validated product attributes (no files).
     *
     * @return array<string, mixed>
     */
    public function productData(): array
    {
        $data = collect($this->validated())->except(['main_image', 'remove_main_image', 'gallery', 'remove_gallery'])->all();

        foreach (['track_stock', 'is_active', 'is_featured'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $data[$flag] = (bool) $data[$flag];
            }
        }

        foreach (['regular_price', 'selling_price', 'cost_price'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = (string) $data[$key];
            }
        }

        return $data;
    }
}
