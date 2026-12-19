# HasanShop: AI Agent Handbook (read fully before touching code)

This is the **single source of truth** for every AI agent working on this repository. It covers what the project is, how it is laid out, the rules every agent must follow, and the business rules that must never be violated.

The full product specification lives in [docs/ai/SPEC.md](docs/ai/SPEC.md). Read only the parts your phase prompt cites. Live progress is in [docs/ai/PROGRESS.md](docs/ai/PROGRESS.md), and per-phase task prompts are in [docs/ai/prompts/](docs/ai/prompts/).

---

## 0. Golden rules (non-negotiable)

1. **Read `docs/ai/PROGRESS.md` first.** Never redo a completed phase.
2. **Touch only the files your phase prompt owns.** Other agents may be working in parallel on other modules, and there is **no git**, so a stray edit cannot be rolled back. If you must change a shared file that the prompt does not list, make the smallest possible additive edit and record it in PROGRESS.md under "Shared-file edits".
3. **Inspect before editing.** Never overwrite a working file blindly. Never delete existing modules, routes, or features.
4. **No fake functionality.** Do not leave placeholder buttons, mock data shipped as the real thing, or invented payment or courier success responses. If a credential is missing, the feature must report "not configured" cleanly.
5. **Never claim done without proof.** A feature is done only when a feature test covers it and `php artisan test` passes.
6. **Do not change composer dependencies.** The only exception is adding `propaganistas/laravel-phone` in phase 00. npm additions for the storefront (`gsap`, `lenis`) are allowed.
7. **Do not touch** `.env` secrets or `vendor/`. Do not run `migrate:fresh` against the dev MySQL database; tests use SQLite in-memory.
8. **Before finishing a phase**, update PROGRESS.md with: what was done, files created or modified, DB changes, test results, open issues, and the next step.

## 1. Stack (fixed, do not change)

| Layer | Choice |
|---|---|
| PHP | **8.3** minimum (Hostinger runs 8.3; composer `config.platform.php` is pinned to 8.3.0, so never use PHP 8.4-only syntax or packages) (bcmath, intl, gd, sodium, pdo_mysql, pdo_sqlite available) |
| Framework | Laravel 13 |
| Modules | nwidart/laravel-modules 13 (`Modules/<Name>`, PSR-4 `Modules\<Name>\` → `app/`) |
| Auth: storefront | session guard `web` → `App\Models\User` (customers) |
| Auth: admin | session guard `admin` → `App\Models\Admin` (Spatie `HasRoles`, guard_name `admin`) |
| Auth: API | **Passport**, guard `api` (`auth:api`), provider `users`. **Do not use Sanctum for auth.** |
| Permissions | spatie/laravel-permission; role `SuperAdmin` bypasses via `Gate::before` |
| Media | spatie/laravel-medialibrary (disk `public`) |
| Admin UI | AdminLTE 4 + Bootstrap 5 from `public/`, layout `resources/views/layouts/app.blade.php`, custom theme `public/css/admin-theme.css` |
| Storefront UI | Blade + **Vite** + hand-written CSS + **GSAP (ScrollTrigger)** + **Lenis**; no React or Vue |
| DB | MySQL `hasanshop` (dev). Tests use **SQLite `:memory:`**, so migrations must be portable (no MySQL-only column types or raw MySQL SQL) |
| Queue / cache | `database` driver |
| Currency | BDT `৳`, locale `en`, timezone from settings (default `Asia/Dhaka`) |

## 2. Module map and ownership

| Module | Responsibility | Key services |
|---|---|---|
| **Admin** (existing) | admin dashboard shell, admin-side customer list | `DashboardService` |
| **Role** (existing) | roles and permissions UI | |
| **User** (existing) | customer accounts, addresses, profile, OTP, API auth | `CustomerService`, `AddressService`, `GuestOrderClaimService` |
| **Setting** | key/value store settings, admin settings pages | `SettingService` (cached), `setting()` helper |
| **Category** | categories CRUD | `CategoryService` |
| **Product** | products, images, pricing, inventory and stock movements | `PricingService`, `ProductService`, `InventoryService` |
| **Cart** | guest/session and persistent carts | `CartService` |
| **Order** | checkout, orders, items, status history, invoices, admin order UI | `CheckoutService`, `OrderService`, `OrderStateMachine`, `DeliveryFeeService`, `OrderNumberGenerator` |
| **Payment** | COD, online gateways, payments, transactions | `PaymentService`, `PaymentGatewayManager`, `Contracts\PaymentGateway`, `Gateways\SslCommerzGateway`, `Gateways\CashOnDelivery` |
| **Courier** | Steadfast integration, shipments, status sync | `CourierManager`, `Contracts\CourierProvider`, `Steadfast\SteadfastClient`, `ShipmentService` |
| **Report** | expenses, financial reports, exports | `ReportService`, `ExpenseService`, `CsvExporter` |
| **Storefront** | public Blade pages (home, shop, product, cart, checkout, tracking), customer dashboard pages, storefront assets | thin controllers that call the other modules' services |

**Communication rule:** a module may call another module's **service classes, models (read-only) and contracts**. It must never write directly to another module's tables. All writes go through the owning module's service. Cross-module events (Laravel events) are used for side effects such as `OrderPlaced`, `OrderStatusChanged`, `PaymentRecorded` and `ShipmentStatusUpdated`.

### Module file conventions (every module)
```
Modules/<Name>/
  app/Enums/            PHP backed enums (OrderStatus, PaymentStatus, ...)
  app/Models/
  app/Services/
  app/Contracts/        interfaces (gateway, courier)
  app/Events/ app/Listeners/ app/Jobs/
  app/Http/Controllers/Admin/     admin Blade controllers
  app/Http/Controllers/Api/V1/    API controllers
  app/Http/Controllers/           storefront/web controllers
  app/Http/Requests/              Form Requests (ALL validation lives here)
  app/Transformers/               API Resources (existing nwidart convention)
  app/Policies/
  app/Providers/                  <Name>ServiceProvider, RouteServiceProvider, EventServiceProvider
  database/migrations/ database/seeders/ database/factories/
  resources/views/admin/...  resources/views/...
  routes/web.php  routes/api.php
  tests/Feature/  tests/Unit/
```
Create a module with `php artisan module:make <Name>`. Then delete the scaffold's stub `Route::resource(...)` / `apiResource(...)` lines and stub controller, and add the module to `modules_statuses.json`. Register its factories, seeders and policies in its provider. Add the module's tests directory to `phpunit.xml`.

**Migration timestamps:** use a module-specific prefix so the ordering is deterministic:

| Module | Prefix |
|---|---|
| Setting | `2026_12_16_000100_` |
| Category | `2026_12_16_000200_` |
| Product | `2026_12_16_000300_` |
| User extensions | `2026_12_16_000400_` |
| Cart | `2026_12_16_000500_` |
| Order | `2026_12_16_000600_` |
| Payment | `2026_12_16_000700_` |
| Courier | `2026_12_16_000800_` |
| Report | `2026_12_16_000900_` |

## 3. Route conventions

| Area | URL | Middleware | Name |
|---|---|---|---|
| Admin pages | `admin/<module>/...` | `web`, `auth:admin`, `permission:<perm>,admin` | `admin.<module>.<action>` |
| Storefront | `/`, `/shop`, `/product/{slug}`, `/cart`, `/checkout`, `/track/{token}` | `web` | `shop.*` |
| Customer area | `/account/...` | `web`, `auth` | `account.*` |
| API | `api/v1/...` | `api`, `throttle:api` (public) / `auth:api` (customer) | `api.v1.*` |
| Webhooks | `webhooks/<provider>` | `api` (no CSRF), signature/token verified | `webhooks.*` |

The existing names `home`, `login`, `registration`, `adminLogin`, `admin.dashboard`, `admin.logout`, `user.dashboard` and `user.logout` **must keep working**.

## 4. Permissions (seeded by `Database\Seeders\PermissionSeeder`, guard `admin`)

`dashboard.view`, `products.view|create|edit|delete`, `categories.view|create|edit|delete`, `inventory.view|adjust`, `orders.view|update|cancel|export`, `customers.view`, `courier.view|book|sync`, `payments.view|collect`, `expenses.view|create|edit|delete`, `reports.view|export`, `settings.view|edit`, `roles.manage`.

Every admin route checks one of these permissions. In views, gate menu items and buttons with `@can`. Role `SuperAdmin` (guard `admin`) gets everything through `Gate::before`.

## 5. API response contract (`App\ApiResponseTrait`)
```json
{ "success": true, "message": "Order created successfully", "data": { ... }, "meta": { "pagination": {...} } }
{ "success": false, "message": "Validation failed", "errors": { "field": ["msg"] } }
```
- Use API Resources (`app/Transformers`) for **every** payload, and never return models raw.
- Status codes: 200/201/204, 401, 403, 404, 409 (duplicate/conflict), 422 (validation), 429, 500 (with a generic message).
- In production, never leak stack traces, file paths, SQL, or credentials.
- Public endpoints never return customer phone or address, except the token-tracking endpoint, which returns a **masked** phone and the area only.

## 6. Money rules (critical)

- DB columns: `decimal(12,2)` for all monetary amounts. Quantities use `unsignedInteger`.
- In PHP, compute with the **`App\Support\Money`** helper (integer paisa internally, `Money::of('1200.00')`, `->add()`, `->multiply(int)`, `->percentageOf()`, `->toDecimal()`). **Never use float arithmetic on money.**
- Discount: `discount_amount = regular_price − selling_price`; `discount_percentage = round(discount_amount / regular_price × 100)` (an integer for display). This is computed **on the backend** by `PricingService`. When `selling_price == regular_price`, there is no discount badge. `selling_price > regular_price` is rejected by validation.
- Display through `money($amount)`, which renders `৳1,200` (no decimals when `.00`).

## 7. Order domain rules

**Statuses** (`Modules\Order\Enums\OrderStatus`): `pending`, `confirmed`, `shipped`, `delivered`, `cancelled`, `returned`.

**Allowed transitions** (enforced only by `OrderStateMachine::transition($order, $to, $actor, $note, $context)`):
```
pending   → confirmed | cancelled
confirmed → shipped   | cancelled
shipped   → delivered | returned
delivered → returned
```
Anything else throws `InvalidOrderTransition` (HTTP 422). Every transition writes `order_status_histories` (from, to, changed_by_type/id, note, meta JSON, created_at) inside the same DB transaction.

**Snapshots on `order_items`:** product_name, sku, unit_regular_price, unit_price (selling), unit_discount, unit_cost, quantity, line_subtotal, line_discount, line_total, line_cost. **`orders`** snapshots delivery_fee, subtotal, discount_total, grand_total, delivery_zone, and the customer name, phone and address. Editing products or settings must never change existing orders.

**Delivery fee:** `DeliveryFeeService::quote(subtotal, zone)` follows the settings rules (default fee, an optional inside/outside Dhaka zone fee, and an optional free threshold). The admin may override the fee **only during the confirm transition** (or while the order is confirmed and not yet shipped). The override recalculates `grand_total`, and the history row records the old fee, the new fee and the reason in its meta.

**Checkout (`CheckoutService::place`)**: all of it runs inside one `DB::transaction`.
1. Idempotency: the client sends `idempotency_key` (a hidden UUID on the form, or a header on the API). There is a unique index on `orders.idempotency_key`; on a repeat the service returns the existing order.
2. Load the products with `lockForUpdate()` and re-price them server-side. Client prices are ignored.
3. Validate stock (when tracking is on) and deduct it through `InventoryService::deduct()`, which creates `inventory_movements` with type `sale`.
4. Create the order, its items and history (`null → pending`), and a payment row.
5. Clear the cart and dispatch `OrderPlaced` after commit.
6. Generate `order_number` = `ORD-YYYYMM-#####`, sequential per month, using a counter row locked with `lockForUpdate`. Generate `tracking_token` = 40 random characters (unique). The public URL is `/track/{token}`.

**Stock policy:** stock is deducted at order placement.
- **Cancel** restores stock once (movement type `cancel_restore`, guarded by `orders.stock_restored_at`).
- **Return** does not restock automatically. The admin explicitly chooses "restock items" (movement type `return_restock`, guarded by the same flag).
- When stock tracking is off (global setting `inventory.enabled`, or a product's `track_stock = false`), there are no checks or deductions.
- Stock must never go negative. Deduction uses a conditional update (`where stock >= qty`) under a lock.

**Payment status** (`PaymentStatus`): `unpaid`, `partially_paid`, `paid`, `refunded`, `failed`, `pending` (online in progress).
- COD orders start `unpaid`. The admin records a collection (amount and date) through `PaymentService::recordCollection()`, and the status derives from the collected sum against `grand_total`.
- **Delivered does NOT imply paid.**
- An online payment is marked paid **only** after server-side validation with the gateway (the validation API or a verified IPN). A unique `payment_transactions.transaction_id` blocks duplicates.

**Courier (Steadfast)** base URL `https://portal.packzy.com/api/v1`, headers `Api-Key`, `Secret-Key`, `Content-Type: application/json`.
- `POST /create_order` with the fields invoice, recipient_name, recipient_phone, recipient_address, cod_amount and note. The response is `consignment.consignment_id` and `consignment.tracking_code`.
- Status endpoints: `GET /status_by_cid/{id}`, `/status_by_invoice/{invoice}`, `/status_by_trackingcode/{code}`.
- Idempotency: the `courier_shipments` table has unique(order_id, provider). Create the row with status `booking` under a lock **before** calling the API. A repeat click sees the existing row and returns it. Retries are allowed only when status = `failed`. The invoice sent is the order_number, so Steadfast itself rejects duplicates.
- Status mapping: `delivered` → may move the order to delivered (only when it is shipped). `cancelled` → shipment cancelled plus an admin alert (no automatic order change). `in_review`, `pending` and `hold` → informational.
- Booking success does **not** mark the order delivered. Booking sets the order to `shipped` only if the admin ticks "mark as shipped".

## 8. Financial definitions (Report module; SQL aggregates only)

These apply over a date range, using `delivered_at` for revenue metrics:
- **Order value (sales)** = Σ grand_total of non-cancelled orders placed in range (a booking metric).
- **Product revenue** = Σ order_items.line_total for orders **delivered** in range, minus line_total of items on orders returned in range (reversal).
- **Product cost (COGS)** = Σ line_cost (unit_cost × qty) on the same basis.
- **Gross profit** = product revenue − product cost.
- **Delivery income** = Σ orders.delivery_fee for delivered, not-returned orders.
- **Delivery expense** = Σ expenses whose category is flagged `is_delivery_expense` (one source only; shipments do not store charges that would be counted again).
- **Other operating expenses** = Σ the remaining expenses in range.
- **Net operating profit** = gross profit + delivery income − delivery expense − other operating expenses.
- **Collected payments** = Σ payments.amount with status `completed` and `paid_at` in range, minus refunds.
- **Outstanding COD** = Σ (grand_total − collected) for delivered, non-returned COD orders.
- **Total discounts** = Σ orders.discount_total on the revenue basis.

Returned orders: revenue, cost and delivery income are excluded. When a return is booked in a later period than its delivery, the reversal is posted in the return period (a negative row in that period's report).

## 9. Settings (`Modules/Setting`)

Table `settings(id, group, key, value TEXT, type, is_encrypted, timestamps)` with unique(group, key). Read with `setting('delivery.default_fee', 80)` and write with `SettingService::set()`. Values are cached forever under `settings.all`; any write clears the cache. Secrets (gateway and courier keys) are stored with `encrypt()`, and they are **never** rendered back into form inputs (the form shows "•••• saved", and an empty input keeps the existing value).

| Group | Keys |
|---|---|
| general | store_name, logo, favicon, phone, email, address, currency_symbol (৳), timezone, site_status (live/maintenance), social links (facebook, instagram, youtube, tiktok), hero_title, hero_subtitle, hero_image, announcement_text |
| checkout | guest_checkout_enabled, registration_enabled, cod_enabled, online_payment_enabled |
| delivery | default_fee, location_based_enabled, inside_dhaka_fee, outside_dhaka_fee, free_delivery_threshold (nullable), instructions |
| payment | gateway (sslcommerz/null), sslcommerz_store_id*, sslcommerz_store_password*, sandbox (bool) |
| courier | steadfast_enabled, steadfast_api_key*, steadfast_secret_key*, steadfast_base_url, pickup_name, pickup_phone, pickup_address, webhook_token* |
| inventory | enabled, low_stock_threshold, reservation_policy (`deduct_on_order`, documented and the only one implemented) |
| notification | order_confirmation_sms, order_status_sms, admin_new_order_email, admin_notify_email |

Keys marked * are encrypted. Business values never live in controllers or config.

## 10. Design system

### Storefront: "Aurora Bazaar"
An editorial, cinematic, layered parallax look. Mobile-first and fast.
- **Palette (CSS custom properties in `resources/storefront/css/tokens.css`):**
  - `--ink #0E0B16`, `--paper #FBF8F3`
  - `--saffron #FF8A1F`, `--magenta #E6357A`, `--teal #12B5A6`
  - `--gold #E9C46A`, `--mute #6B6577`, `--line rgba(14,11,22,.08)`
  - Gradient `--aurora: linear-gradient(120deg,#FF8A1F,#E6357A 45%,#6C3CE9 80%,#12B5A6)`.
- **Type:** display `"Clash Display"`, falling back to `"Space Grotesk"` from Google Fonts. Body `"Inter"`. Fluid sizes use `clamp()`. Tight display letter-spacing (-0.02em).
- **Motion (GSAP + ScrollTrigger + Lenis):**
  - Multi-layer hero parallax (background aurora blob, floating product cut-outs at different depths, headline split-line reveal).
  - Pinned horizontal category rail on desktop that becomes a swipe carousel on mobile.
  - Product cards: 3D tilt plus magnetic "Add" button on pointer devices only; image zoom; discount ribbon.
  - Scroll-velocity marquee of the announcement text; counters; section reveals with clip-path wipes.
  - Fly-to-cart animation; cart drawer slides in from the right (or from the bottom on mobile).
  - Sticky mobile bottom bar (Home / Shop / Search / Cart / Account); sticky "Buy now" bar on product pages on mobile.
- **Accessibility and performance:**
  - `prefers-reduced-motion` disables parallax, tilt and Lenis. Devices with `deviceMemory<4` or coarse pointers get lighter effects.
  - Every animation is progressive enhancement, so the page works with JS off.
  - Lazy images with explicit width and height, using media-library conversions (`thumb` 400px webp, `card` 800px webp, `large` 1600px webp).
  - Targets: LCP < 2.5s and CLS < 0.05.
- **Checkout:** a single page with three fields (name, mobile, address), a zone select (only when location fees are on), payment radio cards for enabled methods, and a live order summary. A big CTA reads "Place order · ৳X".

### Admin: AdminLTE 4 + `public/css/admin-theme.css`
- Primary `#4F46E5` (indigo) with accent `#12B5A6`. Font Inter. Card radius 14px, with soft shadows.
- Compact tables (`table-sm`, sticky header), status badges keyed by enum (`<x-status-badge>`), stat cards (`<x-admin.stat-card>`), ApexCharts.
- Confirm dialogs reuse `resources/views/components/delete.blade.php`, and toastr shows flash messages (`session('message')`, `session('alert-type')`, which already exist).

## 11. Testing and quality

- Tests use `phpunit.xml` with `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:` (set in phase 00). Module test folders are registered as testsuites.
- Tests use `RefreshDatabase`. Use factories for every model; seed permissions in the tests that need them.
- External HTTP (Steadfast, SSLCommerz) is faked with `Http::fake()`. **Never** hit real APIs in tests.
- Run before finishing each phase:
  ```
  php artisan test
  php artisan route:list --except-vendor   (no errors / collisions)
  npm run build                            (when assets touched)
  vendor/bin/pint --dirty
  ```
- If a test fails, fix it before reporting done. Report honestly what does not work.

## 12. Known legacy issues (fixed in phase 00; do not reintroduce)
Phase 00 fixed or replaced these:
- the missing phone package
- missing `HasRoles`
- the stub resource routes in the Admin and User modules that captured `admin/{admin}` and `user/{user}`
- the not-nullable `users.email`
- the insecure OTP password resets (they trusted `uuid`)
- the hardcoded SMS key
- the leaky API 404 handler
- the duplicate `ApiJsonMiddleware`
- the `RoleController` validation against the wrong table

See PROGRESS.md for exactly what changed.

## 13. Credentials required for live testing (the owner supplies these via admin Settings)
- **Steadfast:** API key, secret key, and the webhook bearer token configured in the Steadfast panel.
- **SSLCommerz:** store ID, store password, and the sandbox flag.
- **SMS:** `SMS_API_KEY`, `SMS_SENDER_ID` in `.env`.
