<?php

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Order\Database\Factories\OrderItemFactory;
use Modules\Product\Models\Product;

/**
 * One order line with price, discount and cost snapshots taken at checkout.
 *
 * @property int $id
 * @property int $order_id
 * @property ?int $product_id
 * @property string $product_name
 * @property ?string $sku
 * @property string $unit_regular_price
 * @property string $unit_price
 * @property string $unit_discount
 * @property string $unit_cost
 * @property int $quantity
 * @property string $line_subtotal
 * @property string $line_discount
 * @property string $line_total
 * @property string $line_cost
 */
class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'sku',
        'unit_regular_price', 'unit_price', 'unit_discount', 'unit_cost',
        'quantity', 'line_subtotal', 'line_discount', 'line_total', 'line_cost',
    ];

    protected $hidden = ['unit_cost', 'line_cost'];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'integer',
            'unit_regular_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'unit_discount' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'line_subtotal' => 'decimal:2',
            'line_discount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'line_cost' => 'decimal:2',
        ];
    }

    protected static function newFactory(): OrderItemFactory
    {
        return OrderItemFactory::new();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** The live product (soft-deleted ones included); may be null when the product was removed. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
