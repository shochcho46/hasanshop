<?php

namespace Modules\Category\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared by create and edit.
 */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks categories.create / categories.edit
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug')) && trim($this->input('slug')) === '') {
            $this->merge(['slug' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash:ascii'],
            'description' => ['nullable', 'string', 'max:2000'],
            // Bangla i18n: optional Bangla content.
            'name_bn' => ['nullable', 'string', 'max:120'],
            'description_bn' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name_bn' => __('category::admin.name_bn'),
            'description_bn' => __('category::admin.description_bn'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function categoryData(): array
    {
        $data = collect($this->validated())->except(['image', 'remove_image'])->all();

        if (array_key_exists('is_active', $data)) {
            $data['is_active'] = (bool) $data['is_active'];
        }

        return $data;
    }
}
