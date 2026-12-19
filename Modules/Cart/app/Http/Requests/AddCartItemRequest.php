<?php

namespace Modules\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Cart\Services\CartService;

/**
 * Only a product id and a quantity are accepted. Any price the client sends is ignored.
 */
class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:'.CartService::MAX_LINE_QTY],
        ];
    }

    public function quantity(): int
    {
        return (int) $this->validated('quantity', 1);
    }
}
