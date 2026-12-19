<?php

namespace Modules\Category\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SortCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks categories.edit
    }

    public function rules(): array
    {
        return ['sort_order' => ['required', 'integer', 'min:0', 'max:100000']];
    }
}
