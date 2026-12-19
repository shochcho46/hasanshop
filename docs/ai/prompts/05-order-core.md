# Phase 05: Order core + checkout

**Before you start:** read `CLAUDE.md` (§6, §7 carefully), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P3, P6, P8, P10, P15. It depends on phases 01–04.

## Goal
A bullet-proof checkout and order domain: snapshots, idempotency, locking, the state machine, delivery fees, and secure tracking. There is no admin UI in this phase (phase 08); you do build the service layer and the minimal storefront checkout endpoints.

## Owned files
- `Modules/Order/**`
- `modules_statuses.json` (add the Order line)
- Additive only:
  - bind `Modules\Cart\Contracts\DeliveryQuoter` and `Modules\User\Contracts\ClaimableOrders` in `OrderServiceProvider`
  - update the account order pages in `Modules/User` so they list real orders (only the views or controller methods for orders)

## Tasks
1. **Migrations** (prefix `2026_12_16_000600_`):
   - **`orders`:**

     | Kind | Columns |
     |---|---|
     | Identity | id, order_number (unique), tracking_token (char 40, unique), idempotency_key (string 64, unique nullable) |
     | Customer | customer_id (nullable FK users, nullOnDelete, indexed); customer_name, customer_phone (indexed), customer_address (text), delivery_zone (nullable) |
     | Totals | subtotal, discount_total, items_total, delivery_fee, grand_total (decimal 12,2) |
     | Payment | payment_method (string 30, indexed), payment_status (indexed), paid_amount (decimal 12,2, default 0) |
     | Status | status (indexed), confirmed_at, shipped_at, delivered_at (indexed), cancelled_at, returned_at, stock_restored_at |
     | Notes | customer_note (text nullable), admin_note (text nullable) |
     | Request info | ip_address, user_agent (string 255 nullable) |
     | Other | timestamps, softDeletes; index (status, created_at) |

   - `order_items`: id, order_id (FK cascade), product_id (nullable FK nullOnDelete), product_name, sku, unit_regular_price, unit_price, unit_discount, unit_cost, quantity, line_subtotal, line_discount, line_total, line_cost, timestamps.
   - `order_status_histories`: id, order_id (FK cascade), from_status (nullable), to_status, changed_by_type, changed_by_id (nullable), note (text nullable), meta (json nullable), created_at. Index (order_id, created_at).
   - `order_notes`: id, order_id, admin_id, body, created_at (internal notes thread).
   - `order_number_sequences`: period (char 6, primary), last_number (unsigned int).
2. **Enums:** `OrderStatus` (with `label()`, `color()`, `allowedTransitions()`) and `PaymentStatus`. The `PaymentMethod` string ids come from the Payment registry later; for now `cod` and `online`.
3. **`DeliveryFeeService` implements `DeliveryQuoter`:**
   - `quote(Money $itemsTotal, ?string $zone): Money`
   - Order of rules: (1) if the free threshold is set and itemsTotal ≥ threshold, the fee is 0; (2) if location_based_enabled, use the inside or outside fee according to the zone (with no zone, the default); (3) otherwise the default fee.
   - `zones()` returns the options to show at checkout.
4. **`OrderNumberGenerator`:** `ORD-YYYYMM-00001`, using the sequences table with `lockForUpdate` inside the transaction, and SQLite-safe.
5. **`CheckoutService::place(CheckoutData $dto, ?User $user, Cart $cart): Order`.** Implement exactly the steps in `CLAUDE.md` §7.
   - `CheckoutData` holds name, phone (normalised with `PhoneNormalizer`), address, zone, payment_method, note and idempotency_key.
   - Check that guest checkout is enabled (`setting('checkout.guest_checkout_enabled')`); when it is false, guests must log in.
   - Payment method availability is checked through an interface `Modules\Order\Contracts\PaymentMethodResolver` (`isAvailable(string $method): bool`, `available(): array`). Bind a default implementation that reads `checkout.cod_enabled` (cod) and `checkout.online_payment_enabled` plus a configured gateway (online). Phase 06 replaces this binding with the Payment module's implementation.
   - Re-price each line from the locked product rows and snapshot cost_price.
   - Stock deduction goes through `InventoryService::deduct`. On `InsufficientStockException`, roll back and throw a domain error that lists the products affected (422).
   - Increment `products.sold_count` through ProductService, never by a direct write from Order.
   - After commit, dispatch the `OrderPlaced` event. If the method is `online`, return the order with payment_status `pending`; phase 06 handles the redirect.
   - Duplicate `idempotency_key`: return the existing order (no new order, no new stock deduction).
6. **`OrderStateMachine::transition(Order, OrderStatus $to, Actor $actor, ?string $note, array $context = [])`:**
   - Validates the transition, then sets the timestamp columns and writes the history inside a transaction with the order row locked.
   - Side effects:
     - **cancelled:** restore stock if `stock_restored_at` is null (sets it), and mark pending online payments failed (via the event).
     - **returned:** `context['restock'] === true` restocks once.
     - **confirmed:** `context['delivery_fee']` (optional) overrides the fee. Recompute grand_total with Money and record old and new in the history meta.
   - Dispatch the `OrderStatusChanged` event.
   - `OrderService::updateDeliveryFee(Order, Money, actor, reason)` is allowed only while the status is pending or confirmed. It records a history row with from = to = the current status and `meta.type = fee_change`.
7. **Tracking:**
   - `GET /track/{token}` (`shop.track`) and `GET /track` (a lookup form taking order number plus phone; it redirects to the token URL only when **both** match, throttled at 10 per minute).
   - The page shows the status timeline, items, totals, a masked phone, and courier tracking (when present).
   - `OrderTrackingResource` for the API, with no full phone or full address.
8. **Storefront checkout endpoints** (`shop.checkout.*`):
   - `GET /checkout` gives a minimal working form; phase 10 designs it. The form carries a hidden idempotency UUID that is regenerated per page load.
   - `POST /checkout` places the order and redirects to `/order/success/{token}`. The success page lists the order number, items, subtotal, discount, delivery fee, total, payment method and tracking link.
   - `PlaceOrderRequest` requires name (max 100), phone (a BD mobile), address (max 500), zone (required when location-based fees are on), payment_method (in the available list) and an optional note.
   - Throttled at 10 per minute per IP.
   - `GET /checkout/quote?zone=` returns the delivery fee JSON for a live summary.
9. **Account integration:** customer order list and detail pages under `account.orders.*` with an `OrderPolicy` (owner only). Implement `ClaimableOrders`.
10. **Notifications (simple):** listeners on `OrderPlaced` and `OrderStatusChanged`. They send SMS through `sendSms` when the notification settings allow it (queued), and email the admin on a new order when enabled. All of them are fail-safe (log on error).

## Tests (cover SPEC P18 #3, 6, 7, 8, 10, 11, 12, 13, 14, 15, 22)
- A guest checks out with name, phone and address only: the order is created, the stock is deducted, and the snapshots are correct.
- Disabled COD returns 422; disabled online payment returns 422.
- Fee rules: default, zone, free threshold.
- A product price edit after the order leaves the order_items unchanged.
- A changed delivery setting leaves the existing order's fee unchanged.
- A duplicate idempotency key returns the same order, with stock deducted once.
- Two sequential checkouts for the last unit: the second fails and the stock never goes negative.
- An invalid transition (pending → delivered) throws.
- Cancel restores stock once (calling cancel logic twice cannot double-restore).
- Confirm with a fee override recalculates grand_total and writes the history.
- Tracking by token works; a wrong token returns 404; the lookup with a mismatched phone fails.
- The order number format is correct and unique.

## Done when
All tests pass and PROGRESS.md documents the services, events and contracts.
