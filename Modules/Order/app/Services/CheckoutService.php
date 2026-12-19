<?php

namespace Modules\Order\Services;

use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Cart\Models\Cart;
use Modules\Cart\Models\CartItem;
use Modules\Cart\Services\CartService;
use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\DataTransferObjects\CheckoutData;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Exceptions\OrderStockException;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderItem;
use Modules\Order\Support\Actor;
use Modules\Product\Exceptions\InsufficientStockException;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;
use Modules\Product\Services\PricingService;
use Modules\Product\Services\ProductService;
use Modules\Setting\Services\SettingService;

/**
 * Places an order from a cart (CLAUDE.md §7). Everything that writes runs in one DB transaction:
 *
 * 1. Idempotency: a repeated idempotency_key returns the existing order (unique index as the last guard).
 * 2. Products are locked (lockForUpdate) and re-priced server-side; client prices never exist here.
 * 3. Stock is validated and deducted through InventoryService::deduct() (movement type sale).
 * 4. The order, its item snapshots and the first history row (null → pending) are written.
 * 5. After commit the cart is cleared and OrderPlaced is dispatched.
 */
class CheckoutService
{
    public function __construct(
        private readonly CartService $carts,
        private readonly InventoryService $inventory,
        private readonly PricingService $pricing,
        private readonly ProductService $products,
        private readonly DeliveryFeeService $deliveryFees,
        private readonly OrderNumberGenerator $numbers,
        private readonly OrderService $orders,
        private readonly PaymentMethodResolver $paymentMethods,
        private readonly SettingService $settings,
    ) {}

    /**
     * @throws AuthenticationException when guest checkout is disabled and nobody is logged in
     * @throws ValidationException (422) for an unavailable payment method / zone, an empty cart or unavailable products
     * @throws OrderStockException (422) listing the products without enough stock
     */
    public function place(CheckoutData $data, ?User $user, Cart $cart): Order
    {
        if ($user === null && ! $this->guestCheckoutEnabled()) {
            throw new AuthenticationException(__('order::checkout.login_required'));
        }

        // A repeated submission returns the order the first one created (no new order, no new stock movement).
        if ($existing = $this->findByIdempotencyKey($data->idempotencyKey, $user)) {
            return $existing;
        }

        if (! $this->paymentMethods->isAvailable($data->paymentMethod)) {
            throw ValidationException::withMessages(['payment_method' => __('order::checkout.method_unavailable')]);
        }

        if ($this->deliveryFees->locationBased() && ! $this->deliveryFees->isValidZone($data->zone)) {
            throw ValidationException::withMessages(['zone' => __('order::checkout.choose_zone')]);
        }

        if ($data->zone !== null && ! $this->deliveryFees->isValidZone($data->zone)) {
            throw ValidationException::withMessages(['zone' => __('order::checkout.invalid_zone')]);
        }

        try {
            $order = DB::transaction(fn () => $this->createOrder($data, $user, $cart));
        } catch (UniqueConstraintViolationException $e) {
            // A concurrent request with the same key committed first: everything here was rolled back.
            if ($existing = $this->findByIdempotencyKey($data->idempotencyKey, $user)) {
                return $existing;
            }

            throw $e;
        }

        try {
            $this->carts->clear($cart);
        } catch (\Throwable $e) {
            Log::warning('Order placed but the cart could not be cleared.', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }

        event(new OrderPlaced($order));

        return $order;
    }

    public function guestCheckoutEnabled(): bool
    {
        return (bool) $this->settings->get('checkout.guest_checkout_enabled', true);
    }

    private function createOrder(CheckoutData $data, ?User $user, Cart $cart): Order
    {
        $cartItems = CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get();
        $quantities = [];
        foreach ($cartItems as $item) {
            if ($item->quantity > 0) {
                $quantities[$item->product_id] = ($quantities[$item->product_id] ?? 0) + (int) $item->quantity;
            }
        }

        if ($quantities === []) {
            throw ValidationException::withMessages(['cart' => __('order::checkout.cart_empty')]);
        }

        // Lock and re-read every product; prices and stock come from these rows only.
        $products = Product::withTrashed()
            ->with('category')
            ->whereIn('id', array_keys($quantities))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $unavailable = [];
        $short = [];

        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product === null || ! $this->carts->isPurchasableProduct($product)) {
                $unavailable[] = $product !== null ? __('order::checkout.product_unavailable', ['name' => $product->tr('name')]) : __('order::checkout.item_unavailable');

                continue;
            }

            if ($this->inventory->isTracked($product) && $product->stock_quantity < $quantity) {
                $short[] = ['product_id' => $product->id, 'name' => $product->tr('name'), 'requested' => $quantity, 'available' => (int) $product->stock_quantity];
            }
        }

        if ($unavailable !== []) {
            throw ValidationException::withMessages(['items' => $unavailable]);
        }

        if ($short !== []) {
            throw OrderStockException::forProducts($short);
        }

        // Re-price every line from the locked rows (Money only, never floats).
        $lines = [];
        $subtotal = $itemsTotal = Money::zero();

        foreach ($quantities as $productId => $quantity) {
            /** @var Product $product */
            $product = $products->get($productId);

            $regular = Money::of($product->regular_price);
            $selling = Money::of($product->selling_price);
            $unitDiscount = $this->pricing->discountFor($regular, $selling);
            $cost = Money::from($product->cost_price);

            $line = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'unit_regular_price' => $regular->toDecimal(),
                'unit_price' => $selling->toDecimal(),
                'unit_discount' => $unitDiscount->toDecimal(),
                'unit_cost' => $cost->toDecimal(),
                'quantity' => $quantity,
                'line_subtotal' => $regular->multiply($quantity)->toDecimal(),
                'line_discount' => $unitDiscount->multiply($quantity)->toDecimal(),
                'line_total' => $selling->multiply($quantity)->toDecimal(),
                'line_cost' => $cost->multiply($quantity)->toDecimal(),
            ];

            $subtotal = $subtotal->add($regular->multiply($quantity));
            $itemsTotal = $itemsTotal->add($selling->multiply($quantity));
            $lines[] = $line;
        }

        $deliveryFee = $this->deliveryFees->quote($itemsTotal, $data->zone);
        $actor = $user !== null ? Actor::customer($user) : Actor::guest();
        $isOnline = $data->paymentMethod === PaymentMethod::Online->value;

        $order = Order::create([
            'order_number' => $this->numbers->next(),
            'tracking_token' => $this->newTrackingToken(),
            'idempotency_key' => $data->idempotencyKey,
            'customer_id' => $user?->id,
            'customer_name' => $data->name,
            'customer_phone' => $data->phone,
            'customer_address' => $data->address,
            'delivery_zone' => $data->zone,
            'subtotal' => $subtotal->toDecimal(),
            'discount_total' => $subtotal->subtract($itemsTotal)->toDecimal(),
            'items_total' => $itemsTotal->toDecimal(),
            'delivery_fee' => $deliveryFee->toDecimal(),
            'grand_total' => $itemsTotal->add($deliveryFee)->toDecimal(),
            'payment_method' => $data->paymentMethod,
            'payment_status' => $isOnline ? PaymentStatus::Pending : PaymentStatus::Unpaid,
            'paid_amount' => '0.00',
            'status' => OrderStatus::Pending,
            'customer_note' => $data->note,
            'ip_address' => $data->ipAddress,
            'user_agent' => $data->userAgent,
        ]);

        foreach ($lines as $line) {
            OrderItem::create(['order_id' => $order->id] + $line);

            /** @var Product $product */
            $product = $products->get($line['product_id']);

            try {
                $this->inventory->deduct($product, $line['quantity'], $order, $actor->inventoryActor(), "Order {$order->order_number}");
            } catch (InsufficientStockException $e) {
                throw OrderStockException::forProducts([[
                    'product_id' => $e->productId,
                    'name' => $product->tr('name'),
                    'requested' => $e->requested,
                    'available' => $e->available,
                ]]);
            }

            $this->products->incrementSoldCount($product, $line['quantity']);
        }

        $this->orders->recordHistory($order, null, OrderStatus::Pending, $actor, 'Order placed', [
            'payment_method' => $data->paymentMethod,
        ]);

        return $order->load('items');
    }

    /**
     * The order a previous submission with this key created. A key that belongs to another customer is
     * rejected rather than revealing that customer's order.
     */
    private function findByIdempotencyKey(?string $key, ?User $user): ?Order
    {
        if ($key === null) {
            return null;
        }

        $order = Order::query()->where('idempotency_key', $key)->first();

        if ($order === null) {
            return null;
        }

        if ($order->customer_id !== null && $order->customer_id !== $user?->id) {
            throw ValidationException::withMessages(['idempotency_key' => __('order::checkout.form_expired')]);
        }

        return $order->load('items');
    }

    private function newTrackingToken(): string
    {
        do {
            $token = Str::random(40);
        } while (Order::withTrashed()->where('tracking_token', $token)->exists());

        return $token;
    }
}
