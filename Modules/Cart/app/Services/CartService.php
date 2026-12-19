<?php

namespace Modules\Cart\Services;

use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Cart\Contracts\DeliveryQuoter;
use Modules\Cart\DataTransferObjects\CartLine;
use Modules\Cart\DataTransferObjects\CartSummary;
use Modules\Cart\Models\Cart;
use Modules\Cart\Models\CartItem;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;
use Modules\Product\Services\PricingService;

/**
 * The only writer of carts and cart_items.
 *
 * The cart is server-authoritative: it stores product ids and quantities only and is re-priced from the
 * products table on every summary. Guests are identified by a 40-character token (session key
 * "cart_token" on the web, X-Cart-Token header on the API); customers have one persistent cart
 * (carts.user_id is unique). A guest cart's token never opens a customer's cart.
 */
class CartService
{
    public const SESSION_KEY = 'cart_token';

    public const HEADER = 'X-Cart-Token';

    public const MAX_LINE_QTY = 99;

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly PricingService $pricing,
    ) {}

    /**
     * The cart for this visitor.
     *
     * - Customer: their persistent cart. A guest cart named by $token is merged into it first.
     * - Guest: the guest cart named by $token, or a new guest cart.
     *
     * With $create = false nothing is created (returns null when there is no cart yet), so read-only
     * requests never write empty carts.
     */
    public function resolve(?User $user, ?string $token, bool $create = true): ?Cart
    {
        $guestCart = $this->findGuestCart($token);

        if ($user !== null) {
            if ($guestCart !== null) {
                return $this->mergeGuestIntoUser($guestCart, $user);
            }

            return Cart::query()->where('user_id', $user->id)->first()
                ?? ($create ? $this->createUserCart($user) : null);
        }

        if ($guestCart !== null) {
            return $guestCart;
        }

        return $create ? $this->createGuestCart() : null;
    }

    /**
     * A live guest cart by token, or null. Malformed, expired and customer-owned tokens resolve to null.
     */
    public function findGuestCart(?string $token): ?Cart
    {
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }

        return Cart::query()
            ->guest()
            ->where('token', $token)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    /**
     * Add $quantity units of a product (summed with what is already in the cart).
     *
     * @throws ValidationException (422) when the product is not purchasable or the quantity is not allowed
     */
    public function add(Cart $cart, int $productId, int $quantity = 1): CartItem
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => __('cart::cart.quantity_min')]);
        }

        return DB::transaction(function () use ($cart, $productId, $quantity) {
            $this->lockCart($cart);

            $product = $this->findPurchasableProduct($productId);

            /** @var CartItem|null $item */
            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $inCart = $item?->quantity ?? 0;
            $this->assertQuantityAllowed($product, $inCart + $quantity, $inCart);

            if ($item === null) {
                $item = CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                ]);
            } else {
                $item->quantity = $inCart + $quantity;
                $item->save();
            }

            $this->touchActivity($cart);

            return $item;
        });
    }

    /**
     * Set a line's quantity. A quantity of 0 removes the line (returns null).
     *
     * @throws ModelNotFoundException (404) when the item is not in this cart
     * @throws ValidationException (422)
     */
    public function update(Cart $cart, int $itemId, int $quantity): ?CartItem
    {
        if ($quantity < 0) {
            throw ValidationException::withMessages(['quantity' => __('cart::cart.quantity_negative')]);
        }

        return DB::transaction(function () use ($cart, $itemId, $quantity) {
            $this->lockCart($cart);
            $item = $this->findItem($cart, $itemId, lock: true);

            if ($quantity === 0) {
                $item->delete();
                $this->touchActivity($cart);

                return null;
            }

            $product = $this->findPurchasableProduct($item->product_id);
            $this->assertQuantityAllowed($product, $quantity);

            $item->quantity = $quantity;
            $item->save();
            $this->touchActivity($cart);

            return $item;
        });
    }

    /**
     * @throws ModelNotFoundException (404) when the item is not in this cart
     */
    public function remove(Cart $cart, int $itemId): void
    {
        DB::transaction(function () use ($cart, $itemId) {
            $this->findItem($cart, $itemId, lock: true)->delete();
            $this->touchActivity($cart);
        });
    }

    public function clear(Cart $cart): void
    {
        DB::transaction(function () use ($cart) {
            CartItem::query()->where('cart_id', $cart->id)->delete();
            $this->touchActivity($cart);
        });
    }

    /**
     * An item of this cart, or a 404. Items of other carts are never reachable.
     */
    public function findItem(Cart $cart, int $itemId, bool $lock = false): CartItem
    {
        $query = CartItem::query()->where('cart_id', $cart->id)->whereKey($itemId);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    /**
     * Re-price the cart live. Lines whose product is inactive, deleted, or in an inactive or deleted
     * category are removed from the cart and reported in the notices.
     */
    public function summary(?Cart $cart): CartSummary
    {
        if ($cart === null) {
            return CartSummary::empty();
        }

        $items = CartItem::query()
            ->where('cart_id', $cart->id)
            ->with(['product.category', 'product.media'])
            ->orderBy('id')
            ->get();

        $lines = [];
        $notices = [];
        $dropped = [];
        $subtotal = $itemsTotal = Money::zero();

        foreach ($items as $item) {
            $product = $item->product;

            if ($product === null || ! $this->isPurchasableProduct($product)) {
                $dropped[] = $item->id;
                $notices[] = $product !== null
                    ? __('cart::cart.product_removed', ['name' => $product->tr('name')])
                    : __('cart::cart.item_removed');

                continue;
            }

            $line = $this->priceLine($item, $product);
            $lines[] = $line;
            $subtotal = $subtotal->add($line->lineSubtotal);
            $itemsTotal = $itemsTotal->add($line->lineTotal);

            if ($line->issue !== null) {
                $notices[] = "\"{$product->name}\": {$line->issue}";
            }
        }

        if ($dropped !== []) {
            CartItem::query()->where('cart_id', $cart->id)->whereIn('id', $dropped)->delete();
        }

        $deliveryFee = $lines === [] ? Money::zero() : app(DeliveryQuoter::class)->quote($itemsTotal);

        return new CartSummary(
            token: $cart->token,
            lines: $lines,
            subtotal: $subtotal,
            discountTotal: $subtotal->subtract($itemsTotal),
            itemsTotal: $itemsTotal,
            deliveryFee: $deliveryFee,
            payable: $itemsTotal->add($deliveryFee),
            notices: $notices,
        );
    }

    /**
     * Move a guest cart into the customer's persistent cart. Quantities of the same product are summed
     * and capped by stock (when tracked) and by the 99-per-line limit; unavailable products are skipped.
     * The guest cart is deleted afterwards. When the customer has no cart yet the guest cart is adopted.
     */
    public function mergeGuestIntoUser(Cart $guestCart, User $user): Cart
    {
        if (! $guestCart->isGuest()) {
            return $guestCart->user_id === $user->id
                ? $guestCart
                : (Cart::query()->where('user_id', $user->id)->first() ?? $this->createUserCart($user));
        }

        return DB::transaction(function () use ($guestCart, $user) {
            $userCart = Cart::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if ($userCart === null) {
                $guestCart->forceFill(['user_id' => $user->id, 'expires_at' => null])->save();

                return $guestCart;
            }

            $guestItems = CartItem::query()->where('cart_id', $guestCart->id)->with('product.category')->get();

            foreach ($guestItems as $guestItem) {
                $product = $guestItem->product;

                if ($product === null || ! $this->isPurchasableProduct($product)) {
                    continue;
                }

                /** @var CartItem|null $existing */
                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                $quantity = min(($existing?->quantity ?? 0) + $guestItem->quantity, $this->maxQuantity($product));

                if ($quantity < 1) {
                    continue; // out of stock: keep whatever the customer cart already had
                }

                if ($existing === null) {
                    CartItem::create(['cart_id' => $userCart->id, 'product_id' => $product->id, 'quantity' => $quantity]);
                } elseif ($existing->quantity !== $quantity) {
                    $existing->quantity = $quantity;
                    $existing->save();
                }
            }

            CartItem::query()->where('cart_id', $guestCart->id)->delete();
            $guestCart->delete();
            $this->touchActivity($userCart);

            return $userCart;
        });
    }

    /**
     * Delete guest carts with no activity for $days days or past their expiry. Returns the number deleted.
     */
    public function pruneGuestCarts(int $days = Cart::GUEST_LIFETIME_DAYS): int
    {
        $cutoff = now()->subDays(max(1, $days));
        $deleted = 0;

        Cart::query()
            ->guest()
            ->where(fn ($q) => $q->where('updated_at', '<', $cutoff)->orWhere('expires_at', '<', now()))
            ->select('id')
            ->chunkById(500, function ($carts) use (&$deleted) {
                $ids = $carts->pluck('id');
                CartItem::query()->whereIn('cart_id', $ids)->delete();
                $deleted += Cart::query()->whereIn('id', $ids)->delete();
            });

        return $deleted;
    }

    /**
     * Highest quantity one line may hold right now: 99, or the stock when it is tracked.
     */
    public function maxQuantity(Product $product): int
    {
        if (! $this->inventory->isTracked($product)) {
            return self::MAX_LINE_QTY;
        }

        return max(0, min(self::MAX_LINE_QTY, (int) $product->stock_quantity));
    }

    /**
     * Active, not deleted, and in an active, not deleted category.
     */
    public function isPurchasableProduct(Product $product): bool
    {
        $category = $product->category;

        return ! $product->trashed()
            && (bool) $product->is_active
            && $category !== null
            && ! $category->trashed()
            && (bool) $category->is_active;
    }

    private function priceLine(CartItem $item, Product $product): CartLine
    {
        $regular = Money::of((string) $product->regular_price);
        $selling = Money::of((string) $product->selling_price);
        $unitDiscount = $this->pricing->discountFor($regular, $selling);
        $quantity = (int) $item->quantity;

        $availability = $this->inventory->availability($product);
        $maxQty = $this->maxQuantity($product);

        $issue = match (true) {
            $availability === StockAvailability::OutOfStock => __('cart::cart.issue_out_of_stock'),
            $quantity > $maxQty => __('cart::cart.issue_only_available', ['count' => bn_digits($maxQty)]),
            default => null,
        };

        return new CartLine(
            itemId: $item->id,
            product: $product,
            quantity: $quantity,
            unitRegular: $regular,
            unitSelling: $selling,
            unitDiscount: $unitDiscount,
            discountPercentage: $this->pricing->percentageFor($regular, $selling),
            lineSubtotal: $regular->multiply($quantity),
            lineDiscount: $unitDiscount->multiply($quantity),
            lineTotal: $selling->multiply($quantity),
            availability: $availability,
            maxQty: $maxQty,
            isPurchasable: $issue === null,
            issue: $issue,
        );
    }

    /**
     * @throws ValidationException
     */
    private function findPurchasableProduct(int $productId): Product
    {
        $product = Product::query()->with('category')->find($productId);

        if ($product === null || ! $this->isPurchasableProduct($product)) {
            throw ValidationException::withMessages(['product_id' => __('cart::cart.product_unavailable')]);
        }

        return $product;
    }

    /**
     * @throws ValidationException
     */
    private function assertQuantityAllowed(Product $product, int $quantity, int $alreadyInCart = 0): void
    {
        $name = $product->tr('name');
        $already = ['count' => bn_digits($alreadyInCart)];

        if ($quantity > self::MAX_LINE_QTY) {
            throw ValidationException::withMessages([
                'quantity' => __($alreadyInCart > 0 ? 'cart::cart.max_per_product_already' : 'cart::cart.max_per_product', ['max' => bn_digits(self::MAX_LINE_QTY), 'name' => $name] + $already),
            ]);
        }

        if (! $this->inventory->isTracked($product)) {
            return;
        }

        $stock = max(0, (int) $product->stock_quantity);

        if ($stock === 0) {
            throw ValidationException::withMessages(['quantity' => __('cart::cart.out_of_stock', ['name' => $name])]);
        }

        if ($quantity > $stock) {
            throw ValidationException::withMessages([
                'quantity' => __($alreadyInCart > 0 ? 'cart::cart.only_stock_already' : 'cart::cart.only_stock', ['stock' => bn_digits($stock), 'name' => $name] + $already),
            ]);
        }
    }

    private function createGuestCart(): Cart
    {
        return Cart::create([
            'token' => $this->newToken(),
            'user_id' => null,
            'expires_at' => now()->addDays(Cart::GUEST_LIFETIME_DAYS),
        ]);
    }

    private function createUserCart(User $user): Cart
    {
        // createOrFirst survives two concurrent first requests (carts.user_id is unique).
        return Cart::query()->createOrFirst(
            ['user_id' => $user->id],
            ['token' => $this->newToken(), 'expires_at' => null],
        );
    }

    private function newToken(): string
    {
        do {
            $token = Str::random(40);
        } while (Cart::query()->where('token', $token)->exists());

        return $token;
    }

    private function lockCart(Cart $cart): void
    {
        Cart::query()->whereKey($cart->id)->lockForUpdate()->first();
    }

    /**
     * Mark activity: guest carts get a fresh 30-day expiry; customer carts never expire.
     */
    private function touchActivity(Cart $cart): void
    {
        $cart->expires_at = $cart->isGuest() ? now()->addDays(Cart::GUEST_LIFETIME_DAYS) : null;
        $cart->updated_at = now();
        $cart->save();
    }
}
