<?php

namespace Modules\Order\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Order\Models\OrderItem;

/**
 * An order line as snapshotted at checkout. Unit cost and line cost are never exposed.
 *
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var OrderItem $item */
        $item = $this->resource;

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'product_name' => $item->product_name,
            'sku' => $item->sku,
            'quantity' => (int) $item->quantity,
            'unit_regular_price' => $item->unit_regular_price,
            'unit_price' => $item->unit_price,
            'unit_discount' => $item->unit_discount,
            'line_subtotal' => $item->line_subtotal,
            'line_discount' => $item->line_discount,
            'line_total' => $item->line_total,
        ];
    }
}
