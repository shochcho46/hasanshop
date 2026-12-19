<?php

namespace Modules\Product\Http\Requests\Api;

/** GET api/v1/search: q is required (2-100 characters); the listing filters also apply. */
class ProductSearchRequest extends ProductIndexRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('q'))) {
            $this->merge(['q' => trim($this->input('q'))]);
        }
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['q'] = ['required', 'string', 'min:2', 'max:100'];

        return $rules;
    }
}
