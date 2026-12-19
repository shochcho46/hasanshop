<?php

namespace Modules\Product\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Exceptions\InsufficientStockException;
use Modules\Product\Models\InventoryMovement;
use Modules\Product\Models\Product;

/**
 * The only writer of products.stock_quantity and inventory_movements.
 *
 * Policy (setting inventory.reservation_policy = deduct_on_order): stock is deducted when the order is
 * placed (deduct), restored once on cancel (restore with cancel_restore) and restocked on return only
 * when the admin asks for it (restore with return_restock). The "only once" guard lives on the order
 * (orders.stock_restored_at, Order module). Stock never goes below zero.
 */
class InventoryService
{
    /**
     * Global switch (setting inventory.enabled) AND the product's own track_stock flag.
     */
    public function isTracked(Product $product): bool
    {
        return $this->globallyEnabled() && (bool) $product->track_stock;
    }

    public function globallyEnabled(): bool
    {
        return (bool) setting('inventory.enabled', true);
    }

    public function lowStockThreshold(Product $product): int
    {
        return max(0, (int) ($product->low_stock_threshold ?? setting('inventory.low_stock_threshold', 5)));
    }

    public function isOutOfStock(Product $product): bool
    {
        return $this->isTracked($product) && (int) $product->stock_quantity <= 0;
    }

    public function isLowStock(Product $product): bool
    {
        return $this->isTracked($product)
            && (int) $product->stock_quantity > 0
            && (int) $product->stock_quantity <= $this->lowStockThreshold($product);
    }

    public function availability(Product $product): StockAvailability
    {
        return match (true) {
            ! $this->isTracked($product) => StockAvailability::Unlimited,
            $this->isOutOfStock($product) => StockAvailability::OutOfStock,
            $this->isLowStock($product) => StockAvailability::LowStock,
            default => StockAvailability::InStock,
        };
    }

    /**
     * Whether $quantity units can be bought right now (no lock; checkout must still call deduct()).
     */
    public function canFulfil(Product $product, int $quantity): bool
    {
        return ! $this->isTracked($product) || (int) $product->stock_quantity >= $quantity;
    }

    /**
     * Manual or system stock change. Always applied (even when tracking is off) and always recorded.
     *
     * @throws InsufficientStockException when a negative delta would take stock below zero
     */
    public function adjust(
        Product $product,
        int $delta,
        InventoryMovementType|string $type = InventoryMovementType::Adjustment,
        ?Model $reference = null,
        ?string $note = null,
        ?Authenticatable $actor = null,
    ): InventoryMovement {
        if ($delta === 0) {
            throw new InvalidArgumentException('Stock adjustment quantity cannot be zero.');
        }

        $type = $type instanceof InventoryMovementType ? $type : InventoryMovementType::from($type);

        return $this->apply($product, $delta, $type, $reference, $note, $actor);
    }

    /**
     * Deduct stock for a sale. No-op (returns null) when the product is not tracked.
     * Runs in a transaction (a savepoint when the caller already opened one, as checkout does) and locks
     * the product row; the decrement is a conditional UPDATE ... WHERE stock_quantity >= qty.
     *
     * @throws InsufficientStockException
     */
    public function deduct(Product $product, int $quantity, ?Model $reference = null, ?Authenticatable $actor = null, ?string $note = null): ?InventoryMovement
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Deduction quantity must be positive.');
        }

        if (! $this->isTracked($product)) {
            return null;
        }

        return $this->apply($product, -$quantity, InventoryMovementType::Sale, $reference, $note, $actor);
    }

    /**
     * Put stock back (cancel_restore or return_restock). Applies when the product is tracked, or when a
     * sale movement exists for this product and reference (stock was really deducted even if tracking
     * has been switched off since). Otherwise a no-op returning null.
     */
    public function restore(
        Product $product,
        int $quantity,
        InventoryMovementType|string $type = InventoryMovementType::CancelRestore,
        ?Model $reference = null,
        ?string $note = null,
        ?Authenticatable $actor = null,
    ): ?InventoryMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Restore quantity must be positive.');
        }

        $type = $type instanceof InventoryMovementType ? $type : InventoryMovementType::from($type);

        if (! in_array($type, [InventoryMovementType::CancelRestore, InventoryMovementType::ReturnRestock], true)) {
            throw new InvalidArgumentException('Restore type must be cancel_restore or return_restock.');
        }

        if (! $this->isTracked($product) && ! $this->hasSaleFor($product, $reference)) {
            return null;
        }

        return $this->apply($product, $quantity, $type, $reference, $note, $actor);
    }

    private function hasSaleFor(Product $product, ?Model $reference): bool
    {
        if (! $reference) {
            return false;
        }

        return InventoryMovement::query()
            ->where('product_id', $product->id)
            ->where('type', InventoryMovementType::Sale->value)
            ->where('reference_type', $reference->getMorphClass())
            ->where('reference_id', $reference->getKey())
            ->exists();
    }

    private function apply(Product $product, int $delta, InventoryMovementType $type, ?Model $reference, ?string $note, ?Authenticatable $actor): InventoryMovement
    {
        return DB::transaction(function () use ($product, $delta, $type, $reference, $note, $actor) {
            $locked = Product::withTrashed()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            if ($delta < 0) {
                $needed = -$delta;
                $updated = Product::withTrashed()
                    ->whereKey($locked->getKey())
                    ->where('stock_quantity', '>=', $needed)
                    ->decrement('stock_quantity', $needed);

                if ($updated === 0) {
                    throw new InsufficientStockException($locked->id, $needed, (int) $locked->stock_quantity, (string) $locked->name);
                }
            } else {
                Product::withTrashed()->whereKey($locked->getKey())->increment('stock_quantity', $delta);
            }

            $stockAfter = (int) Product::withTrashed()->whereKey($locked->getKey())->value('stock_quantity');

            $movement = new InventoryMovement([
                'product_id' => $locked->id,
                'type' => $type,
                'quantity_change' => $delta,
                'stock_after' => $stockAfter,
                'note' => $note !== null ? mb_substr($note, 0, 500) : null,
            ]);

            if ($reference) {
                $movement->reference()->associate($reference);
            }

            if ($actor instanceof Model) {
                $movement->createdBy()->associate($actor);
            }

            $movement->save();

            // Keep the caller's instance in sync without marking it dirty.
            $product->stock_quantity = $stockAfter;
            $product->syncOriginalAttribute('stock_quantity');

            return $movement;
        });
    }
}
