<?php

namespace Modules\Order\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Order\Models\Order;

/**
 * An order as seen by the customer who placed it (checkout response, my-orders). Includes the delivery
 * details the customer entered, but never costs, admin notes, admin ids, the IP address, the user agent,
 * the idempotency key or courier payloads.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_method' => $order->payment_method,
            'payment_method_label' => $order->paymentMethodLabel(),
            'payment_status' => $order->payment_status->value,
            'payment_status_label' => $order->payment_status->label(),
            'subtotal' => $order->subtotal,
            'discount' => $order->discount_total,
            'items_total' => $order->items_total,
            'delivery_fee' => $order->delivery_fee,
            'total' => $order->grand_total,
            'paid_amount' => $order->paid_amount,
            'items_count' => $this->when(
                $order->relationLoaded('items') || $order->items_count !== null,
                fn () => $order->relationLoaded('items') ? $order->items->count() : (int) $order->items_count,
            ),
            'delivery' => [
                'name' => $order->customer_name,
                'phone' => $order->customer_phone,
                'address' => $order->customer_address,
                'zone' => $order->delivery_zone,
                'zone_label' => $order->zoneLabel(),
            ],
            'note' => $order->customer_note,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'tracking_token' => $order->tracking_token,
            'tracking_url' => $order->trackingUrl(),
            'placed_at' => $order->created_at?->toIso8601String(),
            'confirmed_at' => $order->confirmed_at?->toIso8601String(),
            'shipped_at' => $order->shipped_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'returned_at' => $order->returned_at?->toIso8601String(),
        ];
    }
}
