<?php

namespace Modules\Order\Services;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\DeliveryFeeChangeNotAllowed;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderNote;
use Modules\Order\Models\OrderStatusHistory;
use Modules\Order\Support\Actor;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;
use Modules\Product\Services\ProductService;
use Modules\User\Support\PhoneNormalizer;

/**
 * Order writes that are not status transitions (fee changes, stock restoration, notes) and lookups.
 * Status changes go through OrderStateMachine, which uses restoreStock() and recordHistory() from here.
 */
class OrderService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ProductService $products,
    ) {}

    public function findByTrackingToken(string $token): ?Order
    {
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }

        return Order::query()->where('tracking_token', $token)->first();
    }

    /**
     * Public lookup: the order is returned only when BOTH the order number and the phone match.
     */
    public function findForLookup(string $orderNumber, string $phone): ?Order
    {
        $normalized = PhoneNormalizer::normalize($phone);

        if ($normalized === null) {
            return null;
        }

        return Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->where('customer_phone', $normalized)
            ->first();
    }

    /**
     * Change the delivery fee while the order is pending or confirmed. grand_total is recomputed with
     * Money and a history row (from = to = current status, meta.type = fee_change) records old and new.
     *
     * @throws DeliveryFeeChangeNotAllowed
     */
    public function updateDeliveryFee(Order $order, Money $fee, Actor $actor, ?string $reason = null): Order
    {
        if ($fee->isNegative()) {
            throw new InvalidArgumentException(__('order::admin.fee_negative'));
        }

        DB::transaction(function () use ($order, $fee, $actor, $reason) {
            $locked = $this->lock($order);

            if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::Confirmed], true)) {
                throw new DeliveryFeeChangeNotAllowed;
            }

            $meta = $this->applyDeliveryFee($locked, $fee);
            $locked->save();

            $this->recordHistory($locked, $locked->status, $locked->status, $actor, $reason, ['type' => 'fee_change'] + $meta + ['reason' => $reason]);
        });

        return $order->refresh();
    }

    /**
     * Set a new delivery fee on a locked order and recompute grand_total. Returns the history meta.
     *
     * @return array{delivery_fee: array{old: string, new: string}, grand_total: array{old: string, new: string}}
     */
    public function applyDeliveryFee(Order $locked, Money $fee): array
    {
        if ($fee->isNegative()) {
            throw new InvalidArgumentException(__('order::admin.fee_negative'));
        }

        $oldFee = Money::from($locked->delivery_fee);
        $oldTotal = Money::from($locked->grand_total);
        $newTotal = Money::from($locked->items_total)->add($fee);

        $locked->delivery_fee = $fee->toDecimal();
        $locked->grand_total = $newTotal->toDecimal();

        return [
            'delivery_fee' => ['old' => $oldFee->toDecimal(), 'new' => $fee->toDecimal()],
            'grand_total' => ['old' => $oldTotal->toDecimal(), 'new' => $newTotal->toDecimal()],
        ];
    }

    /**
     * Put the order's stock back exactly once (guarded by orders.stock_restored_at, checked under a row
     * lock). Returns false when it was already restored.
     *
     * @param  InventoryMovementType  $type  CancelRestore (cancel) or ReturnRestock (admin-chosen restock on return)
     */
    public function restoreStock(Order $order, InventoryMovementType $type, Actor $actor, ?string $note = null): bool
    {
        if (! in_array($type, [InventoryMovementType::CancelRestore, InventoryMovementType::ReturnRestock], true)) {
            throw new InvalidArgumentException('Stock can only be restored as cancel_restore or return_restock.');
        }

        $restored = DB::transaction(function () use ($order, $type, $actor, $note) {
            $locked = $this->lock($order);

            if ($locked->stock_restored_at !== null) {
                return false;
            }

            $locked->loadMissing('items');

            foreach ($locked->items as $item) {
                if ($item->product_id === null || $item->quantity < 1) {
                    continue;
                }

                $product = Product::withTrashed()->find($item->product_id);
                if ($product === null) {
                    continue;
                }

                $this->inventory->restore(
                    $product,
                    $item->quantity,
                    $type,
                    $locked,
                    $note ?? ($type === InventoryMovementType::CancelRestore ? "Order {$locked->order_number} cancelled" : "Order {$locked->order_number} returned"),
                    $actor->inventoryActor(),
                );

                if ($type === InventoryMovementType::CancelRestore) {
                    // A cancelled sale never happened: undo the popularity counter too.
                    $this->products->decrementSoldCount($item->product_id, $item->quantity);
                }
            }

            $locked->stock_restored_at = now();
            $locked->save();

            return true;
        });

        $order->refresh();

        return $restored;
    }

    /**
     * Append a row to order_status_histories. Call inside the transaction that made the change.
     *
     * @param  array<string, mixed>  $meta
     */
    public function recordHistory(Order $order, ?OrderStatus $from, OrderStatus $to, Actor $actor, ?string $note = null, array $meta = []): OrderStatusHistory
    {
        return OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            'meta' => $meta === [] ? null : $meta,
        ] + $actor->toHistory());
    }

    /** Internal admin note (order_notes thread). */
    public function addNote(Order $order, Admin $admin, string $body): OrderNote
    {
        $body = trim($body);

        if ($body === '') {
            throw new InvalidArgumentException('A note cannot be empty.');
        }

        return OrderNote::create([
            'order_id' => $order->id,
            'admin_id' => $admin->id,
            'body' => $body,
        ]);
    }

    /**
     * Order counts per status (every status present, zero when none) plus "all". Dashboard widget data.
     *
     * @return array<string, int>
     */
    public function countsByStatus(): array
    {
        $rows = Order::query()->toBase()
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = ['all' => 0];
        foreach (OrderStatus::cases() as $status) {
            $counts[$status->value] = (int) ($rows[$status->value] ?? 0);
            $counts['all'] += $counts[$status->value];
        }

        return $counts;
    }

    /**
     * The latest orders with their item count. Dashboard widget data.
     *
     * @return Collection<int, Order>
     */
    public function recent(int $limit = 10): Collection
    {
        return Order::query()
            ->withCount('items')
            ->latest('created_at')
            ->latest('id')
            ->limit(max(1, $limit))
            ->get();
    }

    /** Re-read the order row with a write lock (call inside a transaction). */
    public function lock(Order $order): Order
    {
        return Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
    }
}
