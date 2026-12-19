<?php

namespace Modules\Category\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks categories.delete
    }

    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'reassign_to' => [
                'nullable',
                'integer',
                Rule::notIn([$category?->id]),
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'reassign_to.not_in' => __('category::admin.reassign_not_in'),
            'reassign_to.exists' => __('category::admin.reassign_exists'),
        ];
    }

    public function attributes(): array
    {
        return ['reassign_to' => __('category::admin.reassign_attribute')];
    }
}
