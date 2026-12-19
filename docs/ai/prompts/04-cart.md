# Phase 04: Cart module

**Before you start:** read `CLAUDE.md` (§2, §5, §6, §7), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P2 (Cart), P14 (cart endpoints). It depends on phase 02 (Product services).

## Goal
A server-authoritative cart that works for guests (session, or a token for the API) and for logged-in customers (persistent), and merges carts on login.

## Owned files
- `Modules/Cart/**`
- `modules_statuses.json` (add the Cart line)

## Tasks
1. **Migrations** (prefix `2026_12_16_000500_`):
   - `carts`: id, token (char 40, unique), user_id (nullable FK, unique when set), expires_at, timestamps.
   - `cart_items`: id, cart_id (FK cascade), product_id (FK cascade), quantity (unsigned int), timestamps, unique(cart_id, product_id).
   - No price stored in the cart; it is always re-priced live.
2. **`CartService`:**
   - `resolve(?User, ?string token): Cart`
     - web: the token lives in the session key `cart_token`
     - API: from the `X-Cart-Token` header; a new token is returned in the response
   - `add(Cart, productId, qty)`, `update(Cart, itemId, qty)` (qty 0 removes the item), `remove`, `clear`
   - `summary(Cart): CartSummary` DTO:
     - lines (product, qty, unit regular, unit selling, unit discount, line totals, availability, `max_qty`)
     - subtotal (Σ regular × qty), discount_total, items_total (Σ selling × qty)
     - delivery fee quote: through `DeliveryFeeService` if the Order module exists, otherwise `setting('delivery.default_fee')`, wrapped in an interface `Modules\Cart\Contracts\DeliveryQuoter` that Order binds later
     - payable
     - all as Money/decimal strings
   - Validation: the product must be active and in an active category; the quantity is ≥ 1 and ≤ stock when tracked, with an upper cap of 99 per line. Inactive or deleted products are dropped from the summary with a notice.
   - `mergeGuestIntoUser(guestCart, user)` runs on the `Illuminate\Auth\Events\Login` listener (web guard): quantities are summed and capped by stock.
3. **Web endpoints (JSON + Blade friendly)**, names `shop.cart.*`:
   - `GET /cart` renders the page (phase 10 designs it; provide a minimal working view `cart::index` for now).
   - `POST /cart/items` and `PATCH /cart/items/{item}` / `DELETE /cart/items/{item}` return the JSON summary plus `count` when `expectsJson`, and redirect back otherwise.
   - `GET /cart/summary` returns JSON.
   - All are CSRF protected and throttled at 60 per minute.
4. **API endpoints:** implement `CartApiController` in `Http/Controllers/Api/V1`. Phase 12 wires the final routes, but register them now under `api/v1/cart` (public, `throttle:60,1`) using the response trait and `CartResource`.
   - The endpoints are `POST /api/v1/cart`, `GET /api/v1/cart`, `PUT /api/v1/cart/{item}` and `DELETE /api/v1/cart/{item}`.
   - If the request bears a valid `auth:api` token, use the user's cart (`auth('api')->user()` without requiring it).
   - An item must belong to the resolved cart, otherwise 404.
5. **Scheduled cleanup:** a `cart:prune` command deletes guest carts older than 30 days. Register it in the module provider's schedule.

## Tests
- A guest adds a product to the cart (web and API).
- An update with qty 0 removes the item.
- A qty above stock is capped, or rejected with 422 when stock is tracked.
- A price change on the product is reflected live; the cart never trusts client prices.
- An inactive product is removed from the summary.
- An item from another cart returns 404.
- Login merges the guest cart into the user cart.
- The API cart works with the X-Cart-Token header.

## Done when
Tests pass and PROGRESS.md documents the `CartService` and `DeliveryQuoter` contract.
