<?php

namespace Modules\Cart\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Cart\DataTransferObjects\CartSummary;

/**
 * Public cart payload: lines with live prices, totals as decimal strings, notices, and the cart token
 * (cart_token, also data.token: send it back as X-Cart-Token on the API). Never includes cost prices.
 *
 * @property CartSummary $resource
 */
class CartResource extends JsonResource
{
    public function __construct(CartSummary $summary)
    {
        parent::__construct($summary);
    }

    public function toArray(Request $request): array
    {
        $data = $this->resource->toArray();

        // cart_token is the documented name for the API (data.token is kept for older clients).
        return ['cart_token' => $data['token']] + $data;
    }
}
