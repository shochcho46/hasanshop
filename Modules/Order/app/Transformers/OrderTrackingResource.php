<?php

namespace Modules\Order\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderItem;
use Modules\Order\Models\OrderStatusHistory;

/**
 * Public tracking payload (CLAUDE.md §5): a masked phone and the delivery area only. The full phone,
 * the address, the customer note, costs, internal notes and request info are never included.
 *
 * @mixin Order
 */
class OrderTrackingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;
        $order->loadMissing(['items', 'histories']);

        return [
            'order_number' => $order->order_number,
            'placed_at' => $order->created_at?->toIso8601String(),
            'status' => ['value' => $order->status->value, 'label' => $order->status->label()],
            'payment' => [
                'method' => $order->payment_method,
                'method_label' => $order->paymentMethodLabel(),
                'status' => $order->payment_status->value,
                'status_label' => $order->payment_status->label(),
            ],
            'customer' => [
                'phone_masked' => $order->maskedPhone(),
                'area' => $order->zoneLabel(),
            ],
            'items' => $order->items->map(fn (OrderItem $item) => [
                'product_name' => $item->product_name,
                'sku' => $item->sku,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
            ])->values()->all(),
            'totals' => [
                'subtotal' => $order->subtotal,
                'discount_total' => $order->discount_total,
                'items_total' => $order->items_total,
                'delivery_fee' => $order->delivery_fee,
                'grand_total' => $order->grand_total,
            ],
            'timeline' => self::timeline($order),
            'shipment' => app(ShipmentTrackingProvider::class)->forOrder($order),
            'tracking_url' => $order->trackingUrl(),
        ];
    }

    /**
     * Status changes only (fee changes and other annotations are internal). Notes are left out because
     * they are written by staff.
     *
     * @return list<array{status: string, label: string, at: ?string}>
     */
    public static function timeline(Order $order): array
    {
        return $order->histories
            ->filter(fn (OrderStatusHistory $h) => $h->isStatusChange())
            ->map(fn (OrderStatusHistory $h) => [
                'status' => $h->to_status->value,
                'label' => $h->to_status->label(),
                'at' => $h->created_at?->toIso8601String(),
            ])->values()->all();
    }
}
