# HasanShop: Development Progress

> Every agent: read this first and update it before finishing. Do not repeat completed phases.

## Phase status
| # | Phase | Status | Notes |
|---|---|---|---|
| 00 | Foundation fixes | done | 74 tests pass; see phase report below |
| 01 | Setting module | done | 102 tests pass (28 new); see phase report below |
| 02 | Category + Product + Inventory | done | 54 Category/Product tests; full suite 201 passed; see phase report below |
| 03 | Customer accounts (User module) | done | 45 User-module tests; see phase report below |
| 04 | Cart module | done | 35 Cart tests; full suite 236 passed; see phase report below |
| 05 | Order core + checkout | done | 47 Order tests; full suite 281 passed (2 skipped); see phase report below |
| 06 | Payment module | done | 32 Payment tests; full suite 313 passed (2 skipped) at the time of the run; see phase report below |
| 07 | Courier (Steadfast) | done | 57 Courier tests; full suite 370 passed (2 skipped); see phase report below |
| 08 | Admin order management | done | 27 admin-order tests (74 Order tests); full suite 397 passed (2 skipped); see phase report below |
| 09 | Report + Expenses | done | 40 Report tests; full suite 437 passed (2 skipped); see phase report below |
| 10 | Storefront UI | done | 19 Storefront tests; full suite 477 passed (2 skipped, 1 intermittent failure from concurrent test runs, see report); see phase report below |
| 11 | Admin theme + dashboard + customer dashboard | done | 22 phase-11 tests; full suite 478 passed (2 skipped); see phase report below |
| 12 | REST API v1 + docs | done | 36 new API tests; full suite 514 passed (2 skipped); Postman collection run against the dev server: 35 requests, 52 assertions, 0 failures; see phase report below |
| 13 | QA + hardening | done | 19 new acceptance tests; full suite 530 passed (2 conditional skips), 0 failures; build, Pint, route:list, fresh migrate+seed all clean; see phase report below |

## 2026-12-20: Dynamic logo and favicon updates

**Done**
- New logo, favicon and other file-setting uploads use Spatie Media Library on the configured `MEDIA_DISK` (`s3` in the checked environment); `SettingService::fileUrl()` returns the media URL.
- Existing local-path assets remain available through the settings-file route until replaced. No automatic migration is performed.
- Favicon rendering uses the current general setting across storefront, admin, authentication, maintenance and order-print layouts. Logo consumers continue to resolve their URL through `SettingService`.

**Files:** `Modules/Setting/app/Models/Setting.php`, `Modules/Setting/app/Services/SettingService.php`, Setting feature tests, and the shared favicon/rendering changes.
**DB changes:** None; uses the existing Spatie `media` table.
**Verification:** Setting tests and `StorefrontPagesTest`: 57 passed (367 assertions); setting-file route listed successfully; Pint and `git diff --check` clean.
**Open issues / next step:** None. No npm install or build is required.

## Shared-file edits log
(For edits to files outside a phase's owned list, record the file, the phase and what changed.)

- **Phase 00** `config/services.php`: added `sms` block (`key`, `sender_id`, `url` from `SMS_API_KEY`, `SMS_SENDER_ID`, `SMS_API_URL`). The phase prompt requires `config('services.sms.*')`.
- **Phase 00** `app/Http/Controllers/Concerns/HandlesOtpPasswordReset.php` (new): the session-based OTP reset flow shared by `HomeController` and `Admin\AdminController`.
- **Phase 00** `app/Jobs/SendSmsJob.php` (new): the queued SMS job, referenced by `helpers.php`.
- **Phase 00** `Modules/Role/app/Http/Requests/{RoleRequest,PermissionRequest,AssignPermissionsRequest}.php` (new): moves RoleController validation into Form Requests.
- **Phase 00** `config/passport.php`: published from the vendor package, unchanged.
- **Phase 01** `app/Helper/helpers.php`: added the `setting(string $key, mixed $default = null): mixed` helper (additive). Pint also normalised imports/spacing in the file (style only; it now imports `Modules\Setting\Services\SettingService`).
- **Phase 01** `resources/views/layouts/adminsidebar.blade.php`: one "Settings" menu entry, wrapped in `@can('settings.view')`.
- **Phase 01** `database/seeders/DatabaseSeeder.php`: calls `Modules\Setting\Database\Seeders\SettingsSeeder` (the phase prompt requires hooking it in).
- **Phase 01** `modules_statuses.json`: added `"Setting": true`. `composer dump-autoload` was run so the merge plugin picks up `Modules/Setting/composer.json` (no dependency change).
- **Phase 02** `resources/views/layouts/adminsidebar.blade.php` (owned, additive): "Products", "Categories" and "Inventory" entries after Role & Permission, gated by `@can('products.view')`, `@can('categories.view')`, `@can('inventory.view')`.
- **Phase 02** `modules_statuses.json` (owned, additive): `"Category": true`, `"Product": true` (written by `module:make`). `composer dump-autoload` was run so the merge plugin picks up the two module `composer.json` files (no dependency change).
- **Phase 02** `resources/views/components/admin/*` (owned, new): reusable anonymous components `<x-admin.stat-card>`, `<x-admin.status-badge>`, `<x-admin.empty-state>`, `<x-admin.money>`, `<x-admin.image-upload>`, `<x-admin.form-field>`, `<x-admin.filter-bar>`.
- **Phase 03** `resources/views/layouts/adminsidebar.blade.php`: one "Customers" menu entry (`admin.customers.index`), wrapped in `@can('customers.view')`, placed after Settings.
- **Phase 04** `modules_statuses.json` (owned, additive): `"Cart": true` (written by `module:make`). `composer dump-autoload` was run so the merge plugin picks up `Modules/Cart/composer.json` (no dependency change). No other shared file was touched.
- **Phase 05** `modules_statuses.json` (owned, additive): `"Order": true` (written by `module:make`; the autoload map already covered `Modules/Order`).
- **Phase 05** `Modules/User` (owned, additive, order pages only): `app/Http/Controllers/Account/OrderController.php` `show()` now also calls `$this->authorize('view', $order)` (OrderPolicy) and eager-loads `items`, `histories` (docblock updated; Pint normalised the file's line endings); `resources/views/account/orders/show.blade.php` rewritten (status/payment badges, delivery details, items, totals, progress, tracking link); `resources/views/account/partials/order-table.blade.php` shows the enum label/colour.
- **Phase 06** `modules_statuses.json` (owned, additive): `"Payment": true` (written by `module:make`). `composer dump-autoload` was run so the merge plugin picks up `Modules/Payment/composer.json` (no dependency change).
- **Phase 06** `Modules/Order/app/Http/Controllers/CheckoutController.php` (additive): `store()` sends online orders (`payment_status = pending`) to `shop.payment.start` instead of the success page (guarded by `Route::has`), and the web redirect is now a 303. The JSON response's `meta.redirect` follows the same rule. Pint normalised the file's line endings.
- **Phase 06** `Modules/Order/resources/views/checkout/success.blade.php` (additive): the "online payment has not been completed yet" notice links to `shop.payment.show` (guarded by `Route::has`).
- **Phase 06** `resources/views/layouts/adminsidebar.blade.php` (additive): one "Payments" entry (`admin.payments.index`) wrapped in `@can('payments.view')`, after Customers.
- **Phase 07** `modules_statuses.json` (owned, additive): `"Courier": true` (written by `module:make`). `composer dump-autoload` was run so the merge plugin picks up `Modules/Courier/composer.json` (no dependency change).
- **Phase 07** `resources/views/layouts/adminsidebar.blade.php` (additive): one "Courier" entry (`admin.courier.index`) wrapped in `@can('courier.view')`, after Payments.
- **Phase 07** `Modules/Setting/resources/views/admin/edit.blade.php` (owned additive, Courier page): after the settings card, `@if ($group === 'courier') @includeIf('courier::admin.partials.settings-test-connection') @endif` (Test connection button + the webhook URL). The courier fields already existed in `SettingSchema`, so nothing else in the Setting module changed.
- **Phase 08** `resources/views/layouts/adminsidebar.blade.php` (additive): one "Orders" entry (`admin.orders.index`) wrapped in `@can('orders.view')`, before Products. The "Payments" and "Courier" entries already existed (phases 06/07).
- **Phase 08** `Modules/Order/app/Services/OrderService.php` (additive, Order module): `countsByStatus()` and `recent(int $limit = 10)` for the phase 11 dashboard (the phase prompt requires them); imports `Illuminate\Database\Eloquent\Collection`.
- **Phase 08** `Modules/Order/app/Services/AdminOrderQuery.php` (new, Order module): the admin list/tab-count/export filter query, shared so the three always agree.
- **Phase 09** `modules_statuses.json` (owned, additive): `"Report": true` (written by `module:make`). `composer dump-autoload` was run so the merge plugin picks up `Modules/Report/composer.json` (no dependency change).
- **Phase 09** `resources/views/layouts/adminsidebar.blade.php` (owned, additive): "Expenses" (`admin.expenses.index`, `@can('expenses.view')`) and "Reports" (`admin.reports.index`, `@can('reports.view')`) after Courier.
- **Phase 10** `modules_statuses.json` (additive): `"Storefront": true` (written by `module:make`). `composer dump-autoload` was run (no dependency change).
- **Phase 10** `Modules/Setting` (additive): a new "Pages" settings group: `app/Support/SettingSchema.php` gains `pages.about|privacy|terms|returns` (textarea, with default text) and `app/Http/Requests/UpdatePagesSettingsRequest.php` (new). `resources/views/maintenance.blade.php` now includes `storefront::maintenance` when it exists (the old markup stays as the fallback).
- **Phase 10** `Modules/Cart/resources/views/index.blade.php`, `Modules/Order/resources/views/{layouts/shop,checkout/create,checkout/success,track/lookup,track/show,partials/items,partials/totals}.blade.php`: re-skinned for the storefront (`order::layouts.shop` now extends `storefront::layouts.shop`). Every form field name, route and controller is unchanged.
- **Phase 10** `resources/views/auth/{login,register,forgetpass,userotp,passconfirm}.blade.php`: re-skinned onto the storefront layout (split layout with the aurora art panel). Field names and routes are unchanged. `resources/views/errors/{404,500}.blade.php` (new): storefront-style error pages; 500 is standalone (no DB, no Vite).
- **Phase 10** `vite.config.js` (owned): the storefront CSS/JS inputs. `package.json` (owned): `gsap`, `lenis`.
- **Phase 11** `resources/views/layouts/adminsidebar.blade.php` (owned): rebuilt (12 sections, `@can` + `Route::has()`, active by route name, pending badge, Settings sub-menu per `SettingSchema` group, Users & Permissions sub-menu). All earlier per-phase entries are kept as items.
- **Phase 11** `Modules/Admin` (owned module): `app/Services/DashboardService.php` (new), `app/View/AdminLayoutComposer.php` (new, registered in `AdminServiceProvider` for `layouts.{header,adminsidebar,footer}`), `tests/Feature/AdminDashboardTest.php`.
- **Phase 11** `Modules/Role` (additive, prompt task 3): `app/Http/Controllers/AdminUserController.php`, `app/Http/Requests/AdminUserRequest.php`, views `admins/{index,form}`, routes `admin.admins.{index,create,store,edit,update,toggle}` (`roles.manage`), `tests/Feature/AdminUsersTest.php`.
- **Phase 11** `Modules/User/app/Http/Controllers/Account/OrderController.php` (additive): `show()` passes a `$courier` block from the `ShipmentTrackingProvider` contract (null when none) for the order-detail tracking link.
- **Phase 11** markup-only edits in other modules' admin views (no logic change): the hand-written `app-content-header` blocks were replaced by `<x-admin.page-header>` (title, subtitle, breadcrumbs, actions slot) in `category::admin.{index,form}`, `courier::admin.shipments.{index,show}`, `order::admin.index` (and `order::admin.show` title is now an `h1.page-title`), `payment::admin.index`, `product::admin.{products.index,products.form,inventory.index,inventory.movements}`, `report::admin.{expenses.index,expenses.form,reports.index}`, `setting::admin.edit`, `user::admin.customers.{index,show}`, `role::{role.index,role.create,role.edit,role.assing,permission.index,permission.create,permission.edit}` (the Role views also lost their duplicate legacy `<h1>` and the "Role & Permision" demo header).
- **Phase 12** `routes/api.php` (not in the owned list; flagged in "Known issues" for phase 12): the default `GET api/user` (`auth:sanctum`, raw model) route was removed; the file now only holds a comment pointing to the module API routes.
- **Phase 12** `app/Providers/AppServiceProvider.php` (owned, rate limiters only): `login` also reads `login`/`phone`/`email`; new `checkout` (10/min per IP, the same definition as the Order module's, so boot order does not matter) and `tracking` (30/min per IP).
- **Phase 12** `Modules/Cart/app/Http/Controllers/Api/V1/CartApiController.php` (owned): a refused first `POST /cart` no longer leaves an empty guest cart behind. `Modules/Order/app/Http/Controllers/Api/V1/OrderTrackingApiController.php` (owned): the 404 message is the generic `Resource not found.`.
- **Phase 03** `tests/Feature/Foundation/RoutesAndSchemaTest.php`: `test_customer_dashboard_route_is_not_captured_by_a_wildcard` now asserts that `/user/dashboard` redirects to `account.dashboard` (the phase 03 prompt requires the redirect) and that `account.dashboard` renders.

- **Phase 13** `app/Providers/AppServiceProvider.php`: `Model::preventLazyLoading(! $this->app->isProduction())` (the full suite ran with it on: no violations).
- **Phase 13** `routes/admin.php`: `admin.dashboard` now also has `permission:dashboard.view,admin` middleware (the controller check stays); dead commented-out survey routes removed; Pint.
- **Phase 13** `routes/web.php`: rewritten tidily with the same routes and names, except: the shadowed legacy `GET /` → `HomeController@home` line was removed (the Storefront module already served `/` named `home`); `POST store/register` gained `throttle:login`; dead commented-out survey routes removed.
- **Phase 13** `routes/console.php`: the demo hourly `inspire` schedule removed (comment lists the module schedules).
- **Phase 13** `app/Http/Controllers/HomeController.php`: unused `home()` removed. `app/Http/Controllers/Admin/AdminController.php`: after sign-in, an admin without `dashboard.view` is sent to the first section their permissions allow (`homeFor()`), instead of a 403.
- **Phase 13** `Modules/Setting/app/Http/Requests/UpdateGeneralSettingsRequest.php`: the logo upload rejects SVGs that carry `<script>`, `on*=` handlers, `javascript:`, `<foreignObject>` or `<!ENTITY` (stored XSS through `/storage/...svg`).
- **Phase 13** deleted (nothing referenced or routed them): `resources/views/auth/passwords/{confirm,email,reset}.blade.php`, `resources/views/auth/verify.blade.php` (laravel/ui leftovers), `resources/views/frontend/**` (old template, used only by the shadowed `HomeController@home`), `resources/views/user/dashboard.blade.php`, `Modules/{Admin,User}/resources/views/{index,layouts/master}.blade.php` (scaffold "Hello World" stubs), `Modules/Admin/app/Http/Controllers/AdminController.php`, `Modules/User/app/Http/Controllers/UserController.php` (scaffold stub controllers), `public/assets/` (AdminLTE demo avatars/photos/logos) and `public/frontend/` (old template CSS/JS/fonts); none referenced anywhere.
- **Phase 13** Pint (style only) on `app/Http/Middleware/ApiJsonMiddleware.php`, `app/Mail/ForgetPassMail.php`, `Modules/Role/app/Providers/{EventServiceProvider,RouteServiceProvider}.php`. Legacy 2024 migrations and published vendor configs were left unformatted on purpose.
- **Phase 13** `README.md` replaced with the real setup guide; `docs/OWNER-GUIDE.md` (new).

## Database changes
(Record each migration added and the tables or columns it creates.)

- **Phase 00** `database/migrations/2026_12_16_000010_update_users_and_admins_for_foundation.php`:
  - `users.email` is now nullable (the unique index stays).
  - Added to `users`: `phone_verified_at` (timestamp, nullable), `otp_expires_at` (timestamp, nullable), `otp_attempts` (unsigned tinyint, default 0), `otp_sent_count` (unsigned smallint, default 0), `otp_sent_date` (date, nullable).
  - Added the same four `otp_*` columns to `admins`.
  - Existing columns are kept: `status`, `otp` (it now stores a bcrypt hash of the OTP), and the legacy `mobile_verified_at`.
- **Phase 00** `database/migrations/2026_12_16_000020_upgrade_oauth_tables_to_passport_13.php`:
  - Rebuilds `oauth_auth_codes`, `oauth_access_tokens`, `oauth_refresh_tokens` and `oauth_clients` with the Passport 13 schema (UUID client ids, `grant_types`, `redirect_uris`, `owner` morph). It also adds `oauth_device_codes` and drops `oauth_personal_access_clients`.
  - It runs **only when those tables are empty**. If any OAuth data exists, it does nothing.
  - Why: under the old Passport 12 schema, Passport 13 treats a confidential client as a `client_credentials` client. It then rejects every token whose user id equals the client id; for example, user 1 could never authenticate.
- **Phase 01** `Modules/Setting/database/migrations/2026_12_16_000100_create_settings_table.php`: `settings(id, group string(50), key string(100), value text nullable, type string(20) default 'string', is_encrypted bool default false, timestamps)`, unique(`group`, `key`).
- **Dev MySQL, phase 01**: ran a non-destructive `php artisan migrate` (only the settings migration was pending) and `db:seed --class="Modules\Setting\Database\Seeders\SettingsSeeder"`: 46 default rows.
- **Dev MySQL (`hasanshop`)**: ran a non-destructive `php artisan migrate`. That ran the five pending 2025_01_15 oauth migrations plus the two migrations above. Then ran `db:seed --class=PermissionSeeder`, `--class=AdminSeeder` and `--class=PassportSetupSeeder`. Result: 30 permissions, 2 roles, 1 new admin, and 1 personal access client.
- **Phase 03** `Modules/User/database/migrations/2026_12_16_000400_create_customer_addresses_table.php`: `customer_addresses(id, user_id FK users cascadeOnDelete, label string(50) default 'Home', recipient_name, phone string(20), address_line text, area string(120) nullable, city string(120) nullable, zone string(20) nullable [inside_dhaka|outside_dhaka], is_default bool default false, timestamps)`, index(`user_id`, `is_default`).
- **Dev MySQL, phase 03**: ran only this migration with `php artisan migrate --path=Modules/User/database/migrations/2026_12_16_000400_create_customer_addresses_table.php` (so phase 02's in-progress migrations were not run).
- **Phase 02** `Modules/Category/database/migrations/2026_12_16_000200_create_categories_table.php`: `categories(id, name string(120), slug string(150) unique, description text nullable, is_active bool default true indexed, sort_order int default 0 indexed, timestamps, deleted_at)`.
- **Phase 02** `Modules/Product/database/migrations/2026_12_16_000300_create_products_table.php`: `products(id, category_id FK categories restrictOnDelete, name string(200), slug string(220) unique, sku string(64) nullable unique, short_description text nullable, description longText nullable, regular_price/selling_price decimal(12,2), cost_price decimal(12,2) default 0, track_stock bool default true, stock_quantity unsigned int default 0, low_stock_threshold unsigned int nullable, is_active bool indexed, is_featured bool indexed, sold_count unsigned int default 0 indexed, views unsigned int default 0, timestamps, deleted_at)`, index(`is_active`, `created_at`).
- **Phase 02** `Modules/Product/database/migrations/2026_12_16_000301_create_inventory_movements_table.php`: `inventory_movements(id, product_id FK products restrictOnDelete, type string(30) indexed, quantity_change int (signed), stock_after unsigned int, reference_type/reference_id nullable morph, note string(500) nullable, created_by_type/created_by_id nullable morph, created_at)`, index(`product_id`, `created_at`). Append-only (no `updated_at`).
- **Phase 04** `Modules/Cart/database/migrations/2026_12_16_000500_create_carts_tables.php`:
  - `carts(id, token char(40) unique, user_id FK users cascadeOnDelete nullable unique, expires_at timestamp nullable indexed, timestamps)`. One persistent cart per customer; guest carts have `user_id` NULL.
  - `cart_items(id, cart_id FK carts cascadeOnDelete, product_id FK products cascadeOnDelete, quantity unsigned int, timestamps)`, unique(`cart_id`, `product_id`). **No price column**: the cart is always re-priced live.
- **Dev MySQL, phase 04**: ran only this migration with `php artisan migrate --path=Modules/Cart/database/migrations/2026_12_16_000500_create_carts_tables.php`.
- **Dev MySQL, phase 02**: ran only these three migrations with `php artisan migrate --path=...` (one `--path` per file). No data seeded; the demo catalog is opt-in (see the phase 02 report).
- **Phase 05** `Modules/Order/database/migrations/2026_12_16_00060{0..4}_*.php`:
  - `orders(id, order_number string(32) unique, tracking_token char(40) unique, idempotency_key string(64) nullable unique, customer_id FK users nullOnDelete nullable indexed, customer_name string(100), customer_phone string(20) indexed, customer_address text, delivery_zone string(20) nullable, subtotal/discount_total/items_total/delivery_fee/grand_total decimal(12,2), payment_method string(30) indexed, payment_status string(20) indexed, paid_amount decimal(12,2) default 0, status string(20) indexed, confirmed_at, shipped_at, delivered_at (indexed), cancelled_at, returned_at, stock_restored_at, customer_note text nullable, admin_note text nullable, ip_address string(45) nullable, user_agent string(255) nullable, timestamps, deleted_at)`, index(`status`, `created_at`).
  - `order_items(id, order_id FK cascade, product_id FK products nullOnDelete nullable, product_name string(200), sku string(64) nullable, unit_regular_price, unit_price, unit_discount, unit_cost, quantity unsigned int, line_subtotal, line_discount, line_total, line_cost (decimal 12,2), timestamps)`.
  - `order_status_histories(id, order_id FK cascade, from_status nullable, to_status, changed_by_type string(20), changed_by_id nullable, note text nullable, meta json nullable, created_at)`, index(`order_id`, `created_at`).
  - `order_notes(id, order_id FK cascade, admin_id FK admins nullOnDelete nullable, body text, created_at)`, index(`order_id`, `created_at`).
  - `order_number_sequences(period char(6) primary, last_number unsigned int default 0)`.
- **Dev MySQL, phase 05**: ran a non-destructive `php artisan migrate --force` (only these five migrations were pending). No data seeded.
- **Phase 06** `Modules/Payment/database/migrations/2026_12_16_00070{0,1}_*.php`:
  - `payments(id, order_id FK orders restrictOnDelete, method string(30) indexed [cod|sslcommerz|manual|…], amount decimal(12,2), status string(20) indexed [pending|completed|failed|refunded], paid_at timestamp nullable indexed, collected_by_admin_id FK admins nullOnDelete nullable, reference string(120) nullable, note string(500) nullable, timestamps)`, index(`order_id`, `status`).
  - `payment_transactions(id, payment_id FK payments cascadeOnDelete, gateway string(30) indexed, transaction_id string(100) **unique**, val_id string(100) nullable, status string(20) indexed [pending|verified|failed|rejected], amount decimal(12,2), currency string(3) default 'BDT', request_payload json nullable, response_payload json nullable, verified_at timestamp nullable, timestamps)`. Payloads never contain the store password.
- **Dev MySQL, phase 06**: ran only these two migrations with `php artisan migrate --force --path=...` (one per file; phase 07's pending courier migrations were not run). No data seeded.
- **Phase 07** `Modules/Courier/database/migrations/2026_12_16_00080{0,1}_*.php`:
  - `courier_shipments(id, order_id FK orders cascadeOnDelete, provider string(30), consignment_id string(64) nullable indexed, tracking_code string(64) nullable indexed, invoice string(64), status string(20) indexed [booking|booked|failed|manual|cancelled], courier_status string(50) nullable indexed, cod_amount decimal(12,2) default 0, request_payload json nullable, response_payload json nullable, last_error text nullable, attempts unsigned tinyint default 0, booked_at timestamp nullable indexed, last_synced_at, delivered_at, timestamps)`, **unique(`order_id`, `provider`)**, index(`provider`, `invoice`). Payloads are redacted (no API key / secret key).
  - `courier_status_logs(id, shipment_id FK courier_shipments cascadeOnDelete, status string(50) nullable, message text nullable, payload json nullable, source string(20) [api|webhook|manual], created_at)`, index(`shipment_id`, `created_at`). Append-only.
- **Dev MySQL, phase 07**: ran only these two migrations with `php artisan migrate --force --path=...`. No data seeded.
- **Phase 09** `Modules/Report/database/migrations/2026_12_16_00090{0,1}_*.php`:
  - `expense_categories(id, name string(80), slug string(100) unique, is_delivery_expense bool default false indexed, is_active bool default true indexed, timestamps)`. The migration inserts the defaults Packaging, Marketing, Office, **Courier (`is_delivery_expense = true`)**, Other (idempotent, `ExpenseCategorySeeder::seedDefaults()`).
  - `expenses(id, expense_category_id FK expense_categories restrictOnDelete, title string(150), amount decimal(12,2), expense_date date indexed, description text nullable, created_by_admin_id FK admins nullOnDelete nullable, timestamps, deleted_at)`, index(`expense_category_id`, `expense_date`). Attachment: media collection `attachment` on the private `local` disk.
- **Dev MySQL, phase 09**: ran only these two migrations with `php artisan migrate --force --path=...` (one per file); the five default categories were inserted by the migration. No other data.

## Outstanding errors / known issues

- **`.env` has an empty `APP_KEY`.** The dev site cannot encrypt sessions or cookies until the owner runs `php artisan key:generate`. Agents must not edit `.env` secrets. Tests use their own key from `phpunit.xml`.
- **SMS is disabled until the owner sets `SMS_API_KEY` / `SMS_SENDER_ID` in `.env`.** Until then `sendSms()` only logs and returns `not_configured`. The old hardcoded bulksmsbd key is in the leaked source history and **should be rotated** with the provider.
- **The pre-existing admin `admin@gmail.com` has no role.** It now gets 403 on the Role pages (`roles.manage`). If it is the owner's account, assign `SuperAdmin` once: `php artisan tinker --execute="App\Models\Admin::where('email','admin@gmail.com')->first()->assignRole('SuperAdmin');"`.
- **The new admin `admin@hasanshop.test` / `password` (SuperAdmin) was seeded on dev.** Change the password.
- ~~`routes/api.php` still has the default `GET api/user` route behind `auth:sanctum`.~~ Resolved in phase 12 (removed).
- ~~The unused scaffold controllers `Modules/Admin/.../AdminController.php` and `Modules/User/.../UserController.php` are still on disk.~~ Resolved in phase 13 (deleted, with their stub views). `Modules/User/app/Http/Controllers/Api/UserAuthController.php` is still on disk (not routed since phase 12; kept because it is a real legacy class, not a stub).
- ~~The legacy auth Blade views still post a hidden `uuid` field.~~ Resolved: phase 10 (customer auth views) and phase 11 (`auth/admin/{otp,confirmpass}`) removed it; no view posts `uuid` any more.

## Phase reports
(Each phase appends: implemented, files created or modified, test results, open issues, next steps.)

### Phase 00: Foundation fixes (done)

**Implemented**

1. **Phone numbers.**
   - Added `propaganistas/laravel-phone` ^6.1 (the only composer change).
   - `validationMobileNumber($number, $iso = 'BD')` normalises `01XXXXXXXXX`, `+8801…` and `8801…` to `01XXXXXXXXX`. It returns `null` for invalid input instead of throwing.
2. **Spatie permissions.**
   - `Admin` uses `HasRoles` with `$guard_name = 'admin'`. It gains `$hidden` (password, otp, remember_token, otp_*) and a `password => hashed` cast.
   - `User` has no roles. It now implements Passport's `OAuthenticatable` and hides the OTP fields.
   - `Gate::before` now uses `method_exists($user,'hasRole') && $user->hasRole('SuperAdmin')`.
   - Registered the aliases `role`, `permission` and `role_or_permission` in `bootstrap/app.php`.
3. **Routes.**
   - Removed the scaffold `Route::resource('admin')`, `Route::resource('user')` and the Sanctum `apiResource` stubs (admin, user, role). No `admin/{admin}` or `user/{user}` route remains.
   - The Role routes now require `auth:admin` plus `permission:roles.manage,admin`.
   - The customer API auth routes have canonical names: `POST api/v1/auth/login` (`api.v1.auth.login`), `POST api/v1/auth/logout` and `GET api/v1/auth/me`.
   - The legacy paths `api/v1/user/login`, `api/v1/user/auth/logout` and `api/v1/user/full/detail` still work, under the names `api.v1.user.legacy.*`.
   - All existing web route names still work.
4. **`bootstrap/app.php`.**
   - `ApiJsonMiddleware` now runs in the `api` group only; the global duplicate and the dead imports are gone.
   - Guests are redirected to `adminLogin` for `admin/*` and to `login` otherwise.
   - A generic JSON exception renderer covers `api/*`, `webhooks/*` and `expectsJson()` requests: 401/403/404/405/422/429/500 in the §5 contract.
   - It adds a `debug` block only for 5xx errors when `app.debug` is on **and** the env is `local`. A 404 never includes file or line.
5. **`ApiResponseTrait` (breaking change to legacy keys).**
   - The keys changed from `status: "success"|"error"` to `success: bool`, plus `message`, `data`, `meta` and `errors`.
   - Paginated resource collections and paginators put the pagination in `meta.pagination` (`current_page`, `last_page`, `per_page`, `total`).
   - Added the static `buildSuccessPayload()`, `buildErrorPayload()` and `paginationMeta()`, which the exception handler reuses.
   - Login API changes:
     - The response is now `{success, message, data: {user, token, token_type}}`; the old shape was the bare `{user, token}`.
     - Wrong credentials return one generic 422 message, with no user enumeration.
     - An inactive account gets 403.
   - `userDetail` / `me` **ignores `user_id`**. Before, any token holder could read any customer.
   - Fixed the `'phone '` key typo in `UserResource`; `user_detail` is now null-safe.
6. **Users table:** see Database changes above.
7. **OTP password reset security (customer and admin).**
   - The account is tracked only in the session: `password_reset_pending` after the lookup, then `password_reset.{guard,user_id,expires}` after the OTP is verified. Request `uuid` is ignored everywhere.
   - OTPs are 6 digits from `random_int`, stored **hashed** with `otp_expires_at` (default 5 minutes). They are single use and allow at most 5 attempts.
   - The send limit is 10 per day per account (`config/auth.php` → `otp.*`, env `OTP_*`). The reset window is 10 minutes and single use.
   - A customer reset session cannot be used on the admin endpoint (guard check).
   - The OTP lookup, send, verify and update routes use a named limiter `throttle:otp` (5/min per IP and route, the same limit as `throttle:5,1` but not shared across routes). The login routes use `throttle:login` (10/min per IP and identifier). The limiters are defined in `AppServiceProvider` together with `api` (60/min).
   - Removed the Google callback `dd()`.
     - The callback logs in an existing active user by email.
     - If no account uses that email, it redirects to registration with a message.
     - It reports "Google login is not configured" when there are no credentials.
   - The admin login no longer leaves a blacklisted admin logged in, and the session is regenerated on login.
   - Country lookups fall back to `BD` when the `countries` table is empty.
   - Registration normalises the phone **before** the unique check and now requires an 8-character password.
8. **`helpers.php`.** All legacy signatures are kept.
   - The SMS key, sender ID and URL now come from `config('services.sms.*')`.
   - `sendSms()` is a logged no-op returning `not_configured` without a key. It returns `success` or `fail` otherwise and no longer has a hardcoded message prefix.
   - Added `App\Jobs\SendSmsJob` (queued, 3 tries).
   - `limitVerification()` now uses the real columns.
   - Added `issueOtp()`, `verifyOtp()` and `money()`. `money()` renders `৳1,200` and `৳99.50`, and uses `setting('general.currency_symbol')` once phase 01 defines `setting()`.
9. **`App\Support\Money`.**
   - Immutable and backed by integer paisa: `of()` (string, int or Money; **throws on float**), `from()` (null-safe), `ofPaisa()`, `zero()`.
   - Arithmetic: `add`, `subtract`, `multiply(int)`, `percentageOf()` (half-up integer).
   - Comparisons: `is*`, `greaterThan[OrEqual]`, `lessThan[OrEqual]`, `equals`, `min`, `max`.
   - Output: `toPaisa()`, `toDecimal()` ("1200.00"), `format()` ("৳1,200"), and JSON / string as a decimal.
   - Strict types and overflow guarded.
10. **Passport.**
    - Published `config/passport.php` and ran `passport:keys`; the keys are in `storage/` and git-ignored.
    - Added `PassportSetupSeeder`, which creates the personal access client for provider `users` only when none exists.
    - Fixed the Passport 12/13 schema mismatch (see Database changes).
    - The login API issues working tokens (feature tested, including user id 1).
11. **RoleController.**
    - Roles and permissions are created and listed on guard `admin`.
    - Uniqueness is checked against the correct table (`permissions` for permissions), scoped to the guard and ignoring the current row on update.
    - Validation lives in Form Requests.
    - `SuperAdmin` cannot be renamed or deleted, and records from other guards return 404.
12. **Seeders and factories.**
    - `PermissionSeeder` creates all 30 §4 permissions, plus `SuperAdmin` (all permissions) and `Manager` (all except `roles.manage` and `settings.edit`). It is idempotent.
    - `AdminSeeder` creates `admin@hasanshop.test` / `password` as SuperAdmin, only if missing.
    - `DatabaseSeeder` calls the three seeders and creates the test user only outside production and only if missing.
    - `UserFactory` gives a unique valid BD phone, with `withoutEmail()` and `inactive()` states. Added `AdminFactory`.
13. **Tests.**
    - `phpunit.xml` uses SQLite `:memory:` with array cache and session, sync queue, array mail and a test-only `APP_KEY`. Added a `Modules` testsuite (`Modules/*/tests/Feature`, `Modules/*/tests/Unit`). All migrations run on SQLite.
    - `tests/Unit/MoneyTest.php`
    - `tests/Feature/Foundation/`:
      - `AdminAuthTest`
      - `RolePermissionTest`
      - `ApiErrorHandlingTest`
      - `ApiAuthTest`
      - `OtpPasswordResetTest`
      - `HelpersTest`
      - `RoutesAndSchemaTest`

**Files created**
- `app/Support/Money.php`, `app/Jobs/SendSmsJob.php`, `app/Http/Controllers/Concerns/HandlesOtpPasswordReset.php`
- `config/passport.php`
- `database/migrations/2026_12_16_000010_update_users_and_admins_for_foundation.php`, `database/migrations/2026_12_16_000020_upgrade_oauth_tables_to_passport_13.php`
- `database/seeders/{PermissionSeeder,AdminSeeder,PassportSetupSeeder}.php`, `database/factories/AdminFactory.php`
- `Modules/Role/app/Http/Requests/{RoleRequest,PermissionRequest,AssignPermissionsRequest}.php`
- `tests/Unit/MoneyTest.php`, `tests/Feature/Foundation/*.php` (7 files)

**Files modified**
- `composer.json` / `composer.lock`, `bootstrap/app.php`, `config/auth.php` (`otp` block), `config/services.php` (`sms`), `.env.example`, `phpunit.xml`
- `app/Models/{User,Admin}.php`, `app/ApiResponseTrait.php`, `app/Helper/helpers.php`, `app/Providers/AppServiceProvider.php`
- `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/Admin/AdminController.php`
- `database/seeders/DatabaseSeeder.php`, `database/factories/UserFactory.php`
- `Modules/{Admin,User,Role}/routes/{web,api}.php`, `Modules/Role/app/Http/Controllers/RoleController.php`
- `Modules/User/app/Http/Controllers/Api/UserAuthController.php`, `Modules/User/app/Transformers/UserResource.php`

**Legacy behaviour that changed**
- API envelope keys: `status` → `success` (bool); errors use `errors`.
- The login API response is wrapped in `data`.
- The `user_id` query parameter on the detail endpoint is ignored.
- OTPs are stored hashed and expire.
- The reset flow ignores `uuid`.
- New passwords need at least 8 characters.
- The Role pages need `roles.manage`.
- Roles and permissions created from the UI use guard `admin` (before, they used `web`).

**Test results**
- `php artisan test`: **74 passed (318 assertions)** on SQLite in-memory.
- `php artisan route:list --except-vendor`: 44 routes, no errors, and no `{admin}` or `{user}` wildcards.
- `composer validate`: valid.
- Pint ran on all touched files.
- No assets were touched, so `npm run build` was not needed.

**Next step:** phase 01 (Setting module). `money()` already calls `setting('general.currency_symbol')` once `setting()` exists. Use `throttle:otp`, `throttle:login` and `throttle:api` for new rate-limited routes.

### Phase 01: Setting module (done)

**Implemented**

1. **Module `Modules/Setting`** (created with `module:make`; scaffold stub controller, stub resource routes and stub views removed; enabled in `modules_statuses.json`). Tests live in `Modules/Setting/tests` and run through the existing `Modules` testsuite (no `phpunit.xml` change needed).
2. **Schema registry `Modules\Setting\Support\SettingSchema`**: the single list of every group/key from CLAUDE.md §9 with type, default and admin form metadata. Groups: general, checkout, delivery, payment, courier, inventory, notification. Social link keys are `general.facebook|instagram|youtube|tiktok`. Types: `string|bool|int|decimal|json|file|secret`. Later phases that need new keys should add them here (with a default) and to the group's Form Request.
3. **`Modules\Setting\Services\SettingService`** (bound with `scoped()`: one shared instance per request / queued job, so long-running workers never read stale values):
   - `get(string "group.key", mixed $default = null): mixed`. Missing row → `$default`, then the schema default. A stored null returns null.
   - `has("group.key"): bool` (non-empty stored value; use it for "is a secret configured").
   - `set(group, key, value, ?type = null)` (type defaults to the schema type, else `string`), `setMany(group, array)` (one transaction), `group(group): array` (schema defaults merged with stored values; **secrets decrypted, internal use only**), `forget("group.key")`.
   - `saveGroupForm(group, validated, clearedKeys)` for the admin form; `fileUrl("group.key")` (public disk URL); `publicSettings()`; `flush()`.
   - Casting: bool ↔ `'1'/'0'`; int; **decimal stored and returned as a normalised string `"80.00"` via `App\Support\Money`** (floats are rejected); json; file = path on the `public` disk; secret = `Crypt::encryptString`, `is_encrypted = true`. An undecryptable secret (rotated APP_KEY) reads as null and logs a warning without the value.
   - Cache: all raw rows under `settings.all` via `Cache::rememberForever`; **secrets stay encrypted inside the cache**. Every write calls `Cache::forget` (and again after commit when inside a transaction). If the table or cache store is missing (fresh install), reads return defaults without caching.
4. **Helper** `setting(string $key, mixed $default = null): mixed` in `app/Helper/helpers.php`, e.g. `setting('delivery.default_fee', 80)` → `"80.00"`. `money()` now picks up `general.currency_symbol`.
   - Return types for later phases: bool keys → `bool`; `inventory.low_stock_threshold` → `int`; delivery fees/threshold → decimal `string` (or `null` for `free_delivery_threshold`), so pass them straight to `Money::of()`; secrets → plaintext string or null.
5. **`SettingsSeeder`** (`Modules\Setting\Database\Seeders`): inserts every schema default that is not stored yet; never overwrites owner edits. Defaults: cod on, online off, guest checkout on, registration on, default fee 80.00, inside Dhaka 70.00, outside 130.00, location fees off, free threshold null, inventory on, low stock 5, `reservation_policy = deduct_on_order`, timezone `Asia/Dhaka`, currency `৳`, site `live`, Steadfast base URL `https://portal.packzy.com/api/v1`, sandbox on, notifications off. Called from `SettingDatabaseSeeder` and `DatabaseSeeder`.
6. **Admin UI** (`layouts.app`, AdminLTE): `GET admin/settings` (`admin.settings.index`, redirects to general), `GET admin/settings/{group}` (`admin.settings.edit`, `permission:settings.view,admin`), `PUT admin/settings/{group}` (`admin.settings.update`, `permission:settings.edit,admin`); `{group}` constrained with `whereIn` to the 7 groups; all behind `auth:admin`.
   - One generic view `setting::admin.edit` driven by the schema: left tab nav, form-switch toggles (hidden `0` + checkbox), selects (timezone list, site status, gateway, reservation policy), currency-prefixed amount inputs, file inputs with preview and "Remove", secret inputs that are always empty with a "•••• saved" hint and a "Clear the saved value" checkbox. Viewers without `settings.edit` get a disabled fieldset and no Save button.
   - One Form Request per group (`UpdateGeneralSettingsRequest`, `UpdateCheckoutSettingsRequest`, `UpdateDeliverySettingsRequest`, `UpdatePaymentSettingsRequest`, `UpdateCourierSettingsRequest`, `UpdateInventorySettingsRequest`, `UpdateNotificationSettingsRequest`) extending `SettingsFormRequest` (adds `clear.<key>` flags for secret/file keys). Notable rules: fees `numeric|min:0|max:100000` plus a 2-decimal regex; free threshold `nullable`, max 10,000,000; logo `mimes:jpg,jpeg,png,webp,svg|max:2048`; favicon `mimes:ico,png|max:1024`; hero image `mimes:jpg,jpeg,png,webp|max:4096`; social links `url:http,https`; `timezone:all`; Steadfast base URL `url:https`; webhook token min 16; checkout requires at least one payment method enabled; `admin_notify_email` required when `admin_new_order_email` is on. The controller resolves the group's Form Request from the container, so validation runs before anything is saved.
   - Uploads go to the `public` disk under `settings/`; a replacement or "Remove" deletes the old file; a failed save deletes the freshly stored upload.
   - Success flashes `message` + `alert-type=success` (toastr).
   - Sidebar: a single "Settings" entry gated by `@can('settings.view')`.
7. **`publicSettings()`** returns only: store (name, logo/favicon URLs, phone, email, address, site_status), currency (code, symbol), social links, hero (title, subtitle, image URL), announcement_text, checkout (guest_checkout_enabled, registration_enabled), payment_methods (`cod_enabled`, `online_payment_enabled` flags; Payment phase should refine "available" with gateway configuration), delivery (fees, location toggle, threshold, instructions). No payment/courier/notification keys at all.
8. **Timezone** applied at boot in `SettingServiceProvider::applyTimezone()` (sets `config('app.timezone')` and `date_default_timezone_set`, only for valid identifiers; wrapped in try/catch so it is safe before migrations).
9. **Maintenance** middleware `Modules\Setting\Http\Middleware\StorefrontOpen`, alias **`storefront.open`**. When `general.site_status = maintenance` it returns a 503 branded page (`setting::maintenance`) or JSON `{success:false,message}` for JSON requests, with `Retry-After`. Logged-in admins (guard `admin`) bypass it so they can preview. **Phase 10 must add `storefront.open` to the `shop.*` route group** (and phase 12 may add it to public storefront API routes). Admin routes do not use it.

**Files created**
- `Modules/Setting/**`: `module.json`, `composer.json` (scaffold), `app/Support/SettingSchema.php`, `app/Models/Setting.php`, `app/Services/SettingService.php`, `app/Http/Controllers/Admin/SettingController.php`, `app/Http/Middleware/StorefrontOpen.php`, `app/Http/Requests/{SettingsFormRequest,UpdateGeneralSettingsRequest,UpdateCheckoutSettingsRequest,UpdateDeliverySettingsRequest,UpdatePaymentSettingsRequest,UpdateCourierSettingsRequest,UpdateInventorySettingsRequest,UpdateNotificationSettingsRequest}.php`, `app/Providers/{SettingServiceProvider,RouteServiceProvider,EventServiceProvider}.php`, `database/migrations/2026_12_16_000100_create_settings_table.php`, `database/factories/SettingFactory.php`, `database/seeders/{SettingsSeeder,SettingDatabaseSeeder}.php`, `resources/views/admin/edit.blade.php`, `resources/views/maintenance.blade.php`, `routes/{web,api}.php` (`api.php` intentionally has no routes yet), `tests/Unit/SettingServiceTest.php`, `tests/Feature/{AdminSettingsTest,StorefrontOpenTest}.php`.

**Files modified**
- `modules_statuses.json`, `app/Helper/helpers.php`, `resources/views/layouts/adminsidebar.blade.php`, `database/seeders/DatabaseSeeder.php` (see Shared-file edits).

**Test results**
- `php artisan test`: **102 passed (485 assertions)**: the 74 phase-00 tests plus 28 new Setting tests (11 unit, 17 feature) covering casting (bool/int/decimal/json), float rejection, encryption at rest (raw DB value and cache never contain the plaintext), cache busting and cache reads without queries, defaults, seeder idempotency, delivery update by an editor, 403 without `settings.edit` / `settings.view`, Manager can view but not edit, guest redirect to `adminLogin`, all 7 pages render, unknown group 404, secrets never rendered + empty keeps + Clear removes, validation errors on every group type, logo upload/replace/remove on the public disk, `publicSettings()` has no secrets, sidebar gating, timezone at boot, maintenance page (HTML + JSON), admin bypass.
- `php artisan route:list --except-vendor`: 47 routes, no errors; the three new `admin.settings.*` routes are listed.
- Pint ran on the module and touched files. No frontend assets were touched (inline CSS in Blade only), so `npm run build` was not needed.

**Open issues / notes for later phases**
- `storefront.open` is not attached to any route yet because the `shop.*` group does not exist (phase 10 owns it).
- The public settings API endpoint is left to phase 12 (`SettingService::publicSettings()` is ready).
- `payment_methods` exposes raw flags only; phase 06 should compute real availability (online only when a gateway and its credentials are configured).
- The dev `.env` still has an empty `APP_KEY` (see above). Secrets cannot be saved on dev until the owner runs `php artisan key:generate`; if the key is ever rotated, stored secrets read back as null and must be re-entered.
- SVG logos are allowed by the phase prompt; they are admin-uploaded only and served from the public disk.

**Next step:** phase 02 (Category + Product + Inventory). Read business values with `setting()` (e.g. `setting('inventory.enabled')`, `setting('inventory.low_stock_threshold')`), never from config.

### Phase 02: Category + Product + Inventory (done)

**Implemented**

1. **Modules `Modules/Category` and `Modules/Product`** (created with `module:make`; the scaffold stub controllers, stub views and stub `Route::resource` / `apiResource` lines were removed; `routes/api.php` in both is intentionally empty until phase 12). Tests run through the existing `Modules` testsuite (no `phpunit.xml` change needed).
2. **Category** (`Modules\Category\Models\Category`: SoftDeletes, media collection `image` (singleFile, jpeg/png/webp, `thumb` 400w webp conversion), scopes `active()`, `ordered()` (sort_order, name), `imageUrl()`; relation `products()`).
   - **`Modules\Category\Services\CategoryService`** (scoped): `create(array $data, ?UploadedFile $image): Category` (unique slug from `slug` or `name`, including trashed rows; sort_order defaults to max+1), `update(Category, array, ?UploadedFile $image, bool $removeImage)`, `toggle(Category)`, `updateSortOrder(Category, int)`, `delete(Category, ?int $reassignTo): int` (returns products moved), `uniqueSlug(string, ?int $ignoreId)`.
   - **Delete rule:** a category with (non-trashed) products throws `Modules\Category\Exceptions\CategoryHasProductsException` unless `reassign_to` is given; then **all** its products (trashed ones too) move via `ProductService::reassignCategory()` in the same transaction, and the category is soft-deleted. Reassigning to itself or to a deleted/missing category is rejected.
   - Admin (`admin/categories`, names `admin.categories.{index,create,store,edit,update,toggle,sort,destroy}`, permissions `categories.view|create|edit|delete`): index with search, status filter, inline display-order input (auto-submits), product count linking to `admin.products.index?category=ID`, activate switch, and a delete modal that asks for a target category when the category has products. One shared create/edit form (name, slug, description, image with drag-drop preview / remove, display order, active). Form Requests `CategoryRequest`, `DeleteCategoryRequest`, `SortCategoryRequest`.
3. **Product** (`Modules\Product\Models\Product`: SoftDeletes; money columns cast `decimal:2` → strings like `"1200.00"`; `stock_quantity`, `sold_count`, `views` are **not** mass assignable).
   - Media: `main` (singleFile) and `gallery`, jpeg/png/webp; conversions `thumb` 400w, `card` 800w, `large` 1600w, all webp; `queued()` normally, `nonQueued()` when `app()->runningUnitTests()`. **Dev note:** the queue driver is `database`, so conversions only appear once a worker runs (`php artisan queue:work`); until then `imageUrl()` falls back to the original file.
   - `imageUrl('thumb'|'card'|'large')`: conversion if generated → original → placeholder. `galleryImages()` returns `[id, thumb, large]`. Placeholder: `GET media/placeholder.svg?label=AB` (`product.placeholder`, public, generated SVG with initials, cached 7 days).
   - Accessors delegating to `PricingService`: `discount_amount` (decimal string), `discount_percentage` (int), `has_discount` (bool). `availability()` delegates to `InventoryService`.
   - Scopes: `active()`, `visible()` (active product in an active, non-deleted category), `stockState('in_stock'|'low_stock'|'out_of_stock'|'untracked')` (honours the global switch and threshold).
   - Relations: `category()` (withTrashed), `movements()` (latest first).
   - Enums: `Modules\Product\Enums\InventoryMovementType` (`initial|adjustment|sale|cancel_restore|return_restock|correction`, `label()`), `Modules\Product\Enums\StockAvailability` (`in_stock|low_stock|out_of_stock|unlimited`, `label()`, `isPurchasable()`).
4. **Service APIs (for later phases)**
   - **`Modules\Product\Services\PricingService`** (singleton, pure, all `App\Support\Money`): `discountAmount(Product): Money`, `discountPercentage(Product): int` (half-up), `hasDiscount(Product): bool`, `priceBreakdown(Product): array{regular, selling, discount_amount (decimal strings), discount_percentage int, has_discount bool}`, plus raw-value versions `breakdown($regular, $selling)`, `discountFor($regular, $selling): Money` (never negative), `percentageFor($regular, $selling): int` (0 when regular is 0). Floats throw.
   - **`Modules\Product\Services\InventoryService`** (scoped): `isTracked(Product)` (= `setting('inventory.enabled')` AND `track_stock`), `globallyEnabled()`, `lowStockThreshold(Product)` (product value, else `setting('inventory.low_stock_threshold')`), `isLowStock`, `isOutOfStock`, `availability(Product): StockAvailability`, `canFulfil(Product, int $qty): bool` (unlocked pre-check), and the writers:
     - `adjust(Product, int $delta, InventoryMovementType|string $type = adjustment, ?Model $ref, ?string $note, ?Authenticatable $actor): InventoryMovement`: always applied and recorded, even when tracking is off; zero delta throws `InvalidArgumentException`.
     - `deduct(Product, int $qty, ?Model $ref, ?Authenticatable $actor, ?string $note): ?InventoryMovement`: returns `null` (no-op) when not tracked; otherwise type `sale`.
     - `restore(Product, int $qty, type = cancel_restore|return_restock, ?Model $ref, ?string $note, ?Authenticatable $actor): ?InventoryMovement`: applies when tracked **or** when a `sale` movement exists for this product + reference (so stock deducted before tracking was switched off still comes back); else `null`. The once-only guard is the Order module's `orders.stock_restored_at`.
     - All writers run in `DB::transaction` (a savepoint inside checkout's transaction), `lockForUpdate()` the product row, decrement with a conditional `UPDATE … WHERE stock_quantity >= qty`, throw `Modules\Product\Exceptions\InsufficientStockException` (`productId`, `requested`, `available`) when short, write one `inventory_movements` row (`stock_after`, morph `reference`, morph `created_by`), and refresh the caller's `$product->stock_quantity`. Stock never goes below 0.
   - **`Modules\Product\Services\ProductService`** (the only writer of `products`): `create(array $data, ?UploadedFile $main, array $gallery, ?Authenticatable $actor)` (initial `stock_quantity` becomes an `initial` movement), `update(Product, array $data, ?UploadedFile $main, array $gallery, bool $removeMain, array $removeGalleryIds, ?Authenticatable $actor)` (a changed `stock_quantity` records a `correction` movement for the difference), `delete` (soft), `toggle(Product, 'is_active'|'is_featured')`, `duplicate(Product)` (inactive copy, stock 0, no SKU, main image copied), `reassignCategory(int $from, int $to): int`, `incrementSoldCount(Product|int, int)`, `decrementSoldCount(Product|int, int)` (never below 0), `incrementViews(Product)`, `uniqueSlug()`. Rejects selling > regular and negative prices with `InvalidArgumentException` as a second line of defence.
   - **`Modules\Product\Services\CatalogService`** (scoped, read-only, public): `query()` (visible products with `category` + `media` eager-loaded), `forListing(['category' => id|slug, 'q', 'sort' => latest|price_asc|price_desc|popular, 'min_price', 'max_price'], int $perPage = 24): LengthAwarePaginator` (invalid sort → latest; invalid price filters ignored), `featured(n)`, `latest(n)`, `bestSelling(n)` (sold_count > 0), `discounted(n)` (by discount ratio), `categories()` (active, ordered, with active-product counts), `findActiveBySlugOrId(int|string): ?Product`, `flushCache()`. Home sections cache **ordered id lists** for 10 minutes under a version key (`catalog.cache_version`); `ProductServiceProvider` bumps the version on every Product/Category `saved`/`deleted`/`restored`, and `ProductService` bumps it after media changes. Ids are re-hydrated through `visible()`, so a product deactivated since caching never leaks.
5. **Admin UI** (AdminLTE, `layouts.app`, toastr flashes):
   - **Products** `admin/products` (`admin.products.{index,create,store,edit,update,toggle,duplicate,destroy}`; `products.view|create|edit|delete`): compact table with thumbnail, name/SKU/featured badge, category, selling price with struck-through regular price and `-N%` badge, stock badge + quantity, active switch, actions dropdown (edit, feature toggle, duplicate, stock history, delete via the shared `components/delete` modal). Filters: search (name/SKU), category, status (active/inactive/featured), stock state (only when inventory is on). 20 per page.
   - Shared create/edit form: left = name, category, short + full description (textarea), SKU, slug; right = main image (drag-drop preview, remove), gallery multi-upload + per-image delete checkboxes, regular/selling/cost price with a **display-only** JS discount preview (integer paisa in JS; the server recalculates), stock card (track toggle, quantity, low-stock threshold, link to history) **only when `inventory.enabled`**, Active and Featured switches. Validation in `ProductRequest` (`regular_price required|numeric|min:0|decimal:0,2`, `selling_price required|numeric|min:0|decimal:0,2|lte:regular_price`, `cost_price nullable|numeric|min:0|decimal:0,2`, images `image|mimes:jpg,jpeg,png,webp|max:4096`, gallery max 12 per upload, SKU unique).
   - **Inventory** `admin/inventory` (`admin.inventory.index`, `inventory.view`): stat cards (low / out / not tracked, clickable filters), search, category and stock filters, lowest stock first; an **Adjust** modal (+/- quantity, type adjustment/correction, required reason) posting to `admin.inventory.adjust` (`inventory.adjust`, `AdjustStockRequest`); per-product history `admin.inventory.movements` (date, type, change, stock after, reference, note, actor). Shows a notice with a link to Settings when stock tracking is globally off.
   - Sidebar: Products / Categories / Inventory, each `@can`-gated.
6. **Factories and seeders**: `CategoryFactory` (`inactive()`), `ProductFactory` (`priced($regular, $selling, $cost)`, `stock($qty, $tracked)`, `untracked()`, `inactive()`, `featured()`; note: factory stock bypasses the ledger). **`Modules\Product\Database\Seeders\CatalogSeeder`**: 6 categories, 24 products (realistic BDT prices, mixed discounts and stock levels incl. low/out of stock, placeholder images), created through the services so `initial` movements exist; idempotent. `ProductDatabaseSeeder` calls it only when `app()->isLocal()`. It was **not** run on dev; to load demo data: `php artisan db:seed --class="Modules\Product\Database\Seeders\CatalogSeeder"`.

**Files created**
- `Modules/Category/**`: `app/Models/Category.php`, `app/Services/CategoryService.php`, `app/Exceptions/CategoryHasProductsException.php`, `app/Http/Controllers/Admin/CategoryController.php`, `app/Http/Requests/{CategoryRequest,DeleteCategoryRequest,SortCategoryRequest}.php`, `app/Providers/{CategoryServiceProvider,RouteServiceProvider,EventServiceProvider}.php`, `database/migrations/2026_12_16_000200_create_categories_table.php`, `database/factories/CategoryFactory.php`, `database/seeders/CategoryDatabaseSeeder.php` (scaffold), `resources/views/admin/{index,form}.blade.php`, `routes/{web,api}.php`, `tests/Feature/CategoryAdminTest.php`, plus scaffold `module.json`, `composer.json`, `config/config.php`, `package.json`, `vite.config.js`, `resources/assets/*`.
- `Modules/Product/**`: `app/Models/{Product,InventoryMovement}.php`, `app/Enums/{InventoryMovementType,StockAvailability}.php`, `app/Exceptions/InsufficientStockException.php`, `app/Services/{PricingService,InventoryService,ProductService,CatalogService}.php`, `app/Http/Controllers/Admin/{ProductController,InventoryController}.php`, `app/Http/Controllers/PlaceholderImageController.php`, `app/Http/Requests/{ProductRequest,AdjustStockRequest}.php`, `app/Providers/{ProductServiceProvider,RouteServiceProvider,EventServiceProvider}.php`, `database/migrations/2026_12_16_000300_create_products_table.php`, `database/migrations/2026_12_16_000301_create_inventory_movements_table.php`, `database/factories/ProductFactory.php`, `database/seeders/{ProductDatabaseSeeder,CatalogSeeder}.php`, `resources/views/admin/products/{index,form}.blade.php`, `resources/views/admin/inventory/{index,movements}.blade.php`, `resources/views/admin/inventory/partials/adjust-modal.blade.php`, `routes/{web,api}.php`, `tests/Unit/PricingServiceTest.php`, `tests/Feature/{ProductAdminTest,InventoryAdminTest,InventoryServiceTest,CatalogServiceTest,CatalogSeederTest}.php`, plus scaffold files as above.
- `resources/views/components/admin/{stat-card,status-badge,empty-state,money,image-upload,form-field,filter-bar}.blade.php`.

**Files modified**
- `modules_statuses.json`, `resources/views/layouts/adminsidebar.blade.php` (see Shared-file edits).

**Test results**
- `php artisan test Modules/Product Modules/Category`: **54 passed (267 assertions)**: PricingService (1000/800 → 200 & 20%, equal → no discount, 1500/1200 → 20%, 999/333 → 67%, paisa exactness, breakdown strings, no negative discount, float rejected); admin creates a product with main + gallery images on `Storage::fake('public')` (webp conversions generated, initial movement written); selling > regular → validation error (redirect and 422 JSON); other price/image validation; 403 on create without `products.create`; guest → `adminLogin`; index/create/edit 200; stock fields hidden when inventory off; index filters; edit records a correction; image replace + gallery delete; toggle/duplicate/soft delete; placeholder SVG; sidebar gating; category pages 200, create with image + unique slug, validation, delete blocked with products, delete with reassign moves products (incl. trashed), self-reassign rejected, toggle/sort/search, permissions; inventory adjust writes a movement (service and admin route), negative stock rejected (service and admin), deduct beyond stock throws and leaves stock unchanged, global and per-product tracking off → deduct no-op, restore, low-stock thresholds, stock-state scope; catalog listing visibility, filters (category id/slug, q, min/max price) and all sorts, eager loading, home sections, cache hit + busting on product and category save, `findActiveBySlugOrId`; demo seeder (6/24, idempotent).
- Full `php artisan test` (with phase 03's work present): **201 passed (995 assertions)**.
- `php artisan route:list --except-vendor`: 88 routes, no errors; 19 new (`admin.categories.*` 8, `admin.products.*` 8, `admin.inventory.*` 3) plus `product.placeholder`.
- Pint ran on both modules and the new components. No Vite assets were touched (inline JS/CSS in Blade only), so `npm run build` was not needed.

**Open issues / notes for later phases**
- **Order module (05/08)**: call `InventoryService::deduct($product, $qty, $order)` inside checkout's transaction after locking/re-pricing; catch `InsufficientStockException`. Use `restore(..., 'cancel_restore'|'return_restock', $order)` guarded by `orders.stock_restored_at`. Call `ProductService::incrementSoldCount()` / `decrementSoldCount()` for popularity (Order must not write `products` directly). Snapshot prices with `PricingService::priceBreakdown()` and `cost_price`.
- **Storefront / API (10/12)**: use `CatalogService` only (it already hides inactive products/categories). `findActiveBySlugOrId` accepts numeric strings as ids. Public product payloads must never include `cost_price`.
- Only non-trashed products block a category delete. If a category holding only soft-deleted products is deleted without `reassign_to`, those trashed products keep pointing at the soft-deleted category. They stay hidden, so this does no harm, but restoring one of them would need a category change first. No product-restore UI exists yet.
- A lightweight WYSIWYG editor (optional per the prompt) was not added; the description is a plain textarea.
- Image conversions on dev need a queue worker (see above).

**Next step:** phase 04 (Cart) can rely on `InventoryService::canFulfil()` / `availability()` and `PricingService`; phase 05 on `deduct()` / `restore()`.

### Phase 03: Customer accounts (done)

**Implemented**

1. **`customer_addresses` table and `Modules\User\Models\CustomerAddress`** (factory `CustomerAddressFactory`, `default()` state). Constants `ZONES` (`inside_dhaka`, `outside_dhaka`) and `LABELS` (Home, Office, Other); helpers `fullAddress()`, `zoneLabel()`, scope `ownedBy($user)`.
2. **`Modules\User\Services\AddressService`**: `listFor`, `defaultFor`, `create`, `update`, `delete`, `setDefault`, `ensureOwnership` (throws `AuthorizationException`), `owns`. Every write runs in a transaction and locks the user's address rows. Invariant: a user with addresses has exactly one default (the first address becomes default; deleting the default promotes the newest remaining one). Phones are stored normalised.
3. **`Modules\User\Support\PhoneNormalizer`** (for checkout/API reuse): `normalize(?string): ?string` → `01XXXXXXXXX` (11 digits, operator digit 3-9) or null; accepts `+880…`, `880…`, spaces, dashes; rejects letters, wrong lengths, non-BD numbers. Also `isValid()`, `mask()` (`017******78`). Validation rule `Modules\User\Rules\BdMobileNumber`.
4. **`App\Models\User` (additive):** `addresses()`, `orders()` (hasMany `Modules\Order\Models\Order` on `customer_id`; throws `LogicException` when the Order module is absent), `static orderModelClass(): ?string`, `static hasOrdersModule(): bool`. **Callers must check `User::hasOrdersModule()` before `orders()`.**
5. **Registration** (`GET /register` `registration`, `POST store/register` `storRegistration`): name, mobile, password + confirmation, optional email (`RegisterCustomerRequest`; phone normalised before the unique check, so `+8801712…` and `01712…` collide; password min 8). Logic in `Modules\User\Services\CustomerService::register()`. Honours `setting('checkout.registration_enabled', true)`: when false both routes redirect to `login` with a message and the login page hides the register link. The new account is logged in and sent to `account.dashboard`. The phone is **not** verified and no guest orders are attached. No `user_details` row is created any more (its `gender_id` is NOT NULL and the form no longer asks for gender; `UserResource` is null-safe).
6. **Login** (`POST validate/login` `loginCheck`): mobile (any accepted format) or email + password via `CustomerService::attempt()`; one generic error for unknown account / wrong password; disabled accounts get an error; session regenerated; `redirect()->intended(account.dashboard)`. Throttled by the new limiter **`customer-login`: 5/min per IP + identifier** (defined in `UserServiceProvider`; the shared `login` limiter used by the admin login is unchanged). Laravel's `Illuminate\Auth\Events\Login` fires on login; phase 04 (Cart) can listen to it.
7. **Logout:** new `POST account/logout` (`account.logout`) and the legacy `GET user/logout` (`user.logout`) both call `HomeController::logout` (logout, session invalidate, token regenerate).
8. **Account area** `/account/*` (middleware `web`, `auth`, names `account.*`; controllers in `Modules/User/app/Http/Controllers/Account/`):
   - `account.dashboard` (overview: order count, recent orders, saved address count, default address, phone verification banner, "link guest orders" banner).
   - `account.profile.edit|update` (name, email; a changed email clears `email_verified_at`; phone is read-only and changes only through OTP re-verification).
   - `account.addresses.index|create|store|edit|update|destroy` + `account.addresses.default` (POST). `CustomerAddressPolicy` (owner only) is checked in the controller; another user's address → **403**, unknown id → 404.
   - `account.password.edit|update` (current + new + confirm, `current_password:web`, must differ; throttled 6/min). Changing the password revokes the customer's Passport tokens and regenerates the session.
   - `account.phone.show`, `account.phone.send` (POST, `throttle:otp`), `account.phone.verify` (POST, `throttle:otp`).
   - `account.orders.index`, `account.orders.show` (`{order}` = order_number, scoped to `$user->orders()`, so another customer's order is 404), `account.orders.claim` (POST). Without the Order module the list shows "No orders yet." and show returns 404.
   - Layout `user::layouts.account` (temporary, AdminLTE CSS, semantic markup) with partials `user::account.partials.{nav,flash,address-card,order-table,no-orders}`. Phase 10/11 restyle it.
   - Legacy `user.dashboard` (`GET user/dashboard`) now **redirects** to `account.dashboard`.
9. **Phone verification + guest order claim:**
   - `PhoneVerificationService::sendCode(User, ?newPhone)` issues the phase-00 hashed/expiring OTP (`issueOtp`) and queues `SendSmsJob` to the target number; the target is remembered in the session (`phone_verification`). Changing the phone sends the code to the **new** number and the account phone changes only after confirmation (uniqueness re-checked under lock). Results: `sent|limit|invalid|taken|already_verified`.
   - `confirm(User, code)` → `verified|invalid_code|no_pending|taken`; on success sets `phone_verified_at` (and the new phone).
   - `Modules\User\Contracts\ClaimableOrders` (`countGuestOrdersForPhone(string)`, `attachGuestOrdersToCustomer(User, string)`), bound with `bindIf` to `Modules\User\Support\NullClaimableOrders` in `UserServiceProvider::register()`. **Phase 05 must `bind()` its Eloquent implementation** (attach only `customer_id IS NULL AND customer_phone = $phone`, idempotent).
   - `GuestOrderClaimService::canClaim/claimableCount/claimGuestOrders` refuse unless `phone_verified_at` is set (`claimableCount` returns 0, `claimGuestOrders` throws `PhoneNotVerified`). Claiming runs automatically after a successful verification and from the "Link orders" button. Registration never claims.
   - When SMS is not configured, the phone page says so (codes cannot be delivered; `sendSms()` logs `not_configured`).
10. **Password recovery:** the phase-00 OTP flow (`forgetMyPass` → `searchUser` → `userOtpLoad` → `validateUserOtp` → `updateUserPassword`) now looks accounts up through `CustomerService::findByIdentifier()` (PhoneNormalizer). Verified end to end for a phone-only customer (SMS job captured, new password works for login). The views `auth/{forgetpass,userotp,passconfirm}` were not changed.
11. **Admin customers** (`admin/customers` `admin.customers.index`, `admin/customers/{customer}` `admin.customers.show`; `auth:admin` + `permission:customers.view,admin`): search by name, phone (any format; normalised exact match plus LIKE) or email; filters status and mobile-verified; addresses count; paginated 20. Once the Order module exists: `withCount('orders')` and `withSum(orders as orders_total, grand_total)` excluding `cancelled`/`returned` (guarded by `User::hasOrdersModule()`); detail shows profile, addresses and the 10 latest orders. Sidebar entry "Customers" gated by `@can('customers.view')`.
12. **Views rewritten:** `resources/views/auth/login.blade.php` and `register.blade.php` (store name from settings, server-rendered flash + field errors, `old()` values, no gender/country fields, no toastr dependency). Shared head/flash partials `user::auth.{head,flash}`.

**Files created**
- `Modules/User/app/Support/{PhoneNormalizer,NullClaimableOrders}.php`, `app/Rules/BdMobileNumber.php`, `app/Models/CustomerAddress.php`, `app/Contracts/ClaimableOrders.php`, `app/Exceptions/PhoneNotVerified.php`, `app/Services/{AddressService,CustomerService,GuestOrderClaimService,PhoneVerificationService}.php`, `app/Policies/CustomerAddressPolicy.php`
- `Modules/User/app/Http/Requests/{RegisterCustomerRequest,CustomerLoginRequest,UpdateProfileRequest,ChangePasswordRequest,AddressRequest,SendPhoneCodeRequest,VerifyPhoneCodeRequest,CustomerSearchRequest}.php`
- `Modules/User/app/Http/Controllers/Account/{DashboardController,ProfileController,PasswordController,AddressController,OrderController,PhoneVerificationController}.php`, `app/Http/Controllers/Admin/CustomerController.php`
- `Modules/User/database/migrations/2026_12_16_000400_create_customer_addresses_table.php`, `database/factories/CustomerAddressFactory.php`
- `Modules/User/resources/views/layouts/account.blade.php`, `account/{dashboard,profile,password,phone}.blade.php`, `account/addresses/{index,form}.blade.php`, `account/orders/{index,show}.blade.php`, `account/partials/{nav,flash,address-card,order-table,no-orders}.blade.php`, `auth/{head,flash}.blade.php`, `admin/customers/{index,show}.blade.php`
- Tests: `Modules/User/tests/Feature/{CustomerAuthTest,AccountAddressTest,AccountProfilePasswordTest,PhoneVerificationTest,PasswordRecoveryTest,AdminCustomersTest}.php`, `tests/Unit/{GuestOrderClaimServiceTest,PhoneNormalizerTest}.php`, `tests/Support/FakeClaimableOrders.php`

**Files modified**
- `Modules/User/routes/web.php` (account + admin customers routes), `Modules/User/app/Providers/UserServiceProvider.php` (policy, `customer-login` limiter, `ClaimableOrders` bindIf). Pint also reformatted the untouched scaffold files `UserController.php`, `EventServiceProvider.php`, `RouteServiceProvider.php` (style only).
- `app/Models/User.php` (additive relations/helpers), `app/Http/Controllers/HomeController.php` (customer auth methods: `dashboard`, `login`, `registration`, `validateLogin`, `storRegistration`, `findUserByIdentifier`; constructor throttle → `customer-login`; unused imports removed)
- `resources/views/auth/{login,register}.blade.php`
- Shared: `resources/views/layouts/adminsidebar.blade.php`, `tests/Feature/Foundation/RoutesAndSchemaTest.php` (see Shared-file edits)

**Test results**
- `php artisan test Modules/User/tests`: **45 passed (241 assertions)**.
- Full `php artisan test` (at the time of the run, including phase 02's in-progress work): **147 passed (728 assertions)**, 0 failures.
- `php artisan route:list --except-vendor`: 88 routes, no errors; `login`, `registration`, `loginCheck`, `storRegistration`, `user.dashboard`, `user.logout` still present. (One earlier run failed while phase 02 was mid-scaffold: a stale classmap entry for `Modules/Category/app/Http/Controllers/CategoryController.php`; it resolved itself once phase 02 continued.)
- Pint ran on all phase-03 files. No Vite assets touched, so `npm run build` was not needed.

**Open issues / notes for later phases**
- Phase 05 (Order): bind a real `Modules\User\Contracts\ClaimableOrders`; orders need `customer_id`, `customer_phone` (normalised via `PhoneNormalizer`), `order_number`, `status`, `grand_total`. Replace/extend `user::account.orders.show` with items, payment and tracking. Checkout should prefill from `AddressService::defaultFor($user)` and normalise phones with `PhoneNormalizer::normalize()`.
- Phase 04 (Cart): listen to `Illuminate\Auth\Events\Login` to merge the guest cart.
- Phase 10/11: restyle `user::layouts.account` and the auth pages; the legacy `auth/{forgetpass,userotp,passconfirm}` views still use toastr and the hidden `uuid` field (ignored server-side).
- The OTP columns are shared by password reset and phone verification (one active code per account; requesting one invalidates the other). Acceptable, but documented.
- Phone verification needs SMS credentials (`SMS_API_KEY`, `SMS_SENDER_ID`); without them the page shows "not configured".
- The API login (`UserAuthController`) still uses `validationMobileNumber()` with an optional `country_id`; for BD it produces the same normalised number. Phase 12 may switch it to `PhoneNormalizer`.

**Next step:** phase 04 (Cart) / phase 05 (Order core + checkout).

### Phase 04: Cart module (done)

**Implemented**

1. **Module `Modules/Cart`** (created with `module:make`; the scaffold stub controller, stub views and the stub `Route::resource` / Sanctum `apiResource` lines were removed). Tests run through the existing `Modules` testsuite (no `phpunit.xml` change).
2. **Models** `Modules\Cart\Models\Cart` (`token`, `user_id`, `expires_at`; `items()`, `user()`, `isGuest()`, scope `guest()`, `GUEST_LIFETIME_DAYS = 30`) and `CartItem` (`cart_id`, `product_id`, `quantity`; `product()` includes soft-deleted products). Factories `CartFactory` (`forUser()`), `CartItemFactory`.
3. **`Modules\Cart\Services\CartService`** (scoped; the only writer of `carts` / `cart_items`). Constants `SESSION_KEY = 'cart_token'`, `HEADER = 'X-Cart-Token'`, `MAX_LINE_QTY = 99`.
   - `resolve(?User $user, ?string $token, bool $create = true): ?Cart`. Customer → their persistent cart (created with `createOrFirst`, `expires_at` NULL); if `$token` names a live guest cart it is merged in first. Guest → the guest cart for `$token`, or a new one (40-char `Str::random` token, expires 30 days after last activity). `$create = false` never writes (read endpoints use it, so bots do not create empty carts). A customer cart's token **never** opens that cart for a guest; malformed or expired tokens are ignored.
   - `findGuestCart(?string $token): ?Cart`, `findItem(Cart, int $itemId, bool $lock = false): CartItem` (scoped to the cart; otherwise `ModelNotFoundException` → 404).
   - `add(Cart, int $productId, int $qty = 1): CartItem` (sums into the existing line), `update(Cart, int $itemId, int $qty): ?CartItem` (qty 0 deletes and returns null), `remove(Cart, int $itemId)`, `clear(Cart)`. Writes run in `DB::transaction` with the cart row and the line locked (`lockForUpdate`).
   - Validation (throws `ValidationException` → 422 on JSON, redirect-back with errors on forms): the product must exist, be active, not deleted, in an active non-deleted category (`product_id`: "This product is not available."); the resulting line quantity must be ≥ 1, ≤ 99, and ≤ stock when `InventoryService::isTracked()` (`quantity`: "Only N of "X" available. You already have M in your cart." / "out of stock"). Over-stock requests are **rejected** (422), not silently capped; capping happens only when merging carts.
   - `summary(?Cart): CartSummary` re-prices every line from the `products` row (`App\Support\Money` + `PricingService::discountFor()/percentageFor()`); client prices are never accepted or stored. Lines whose product is inactive, soft-deleted or in an inactive/deleted category are **deleted from the cart** and reported in `notices`. Lines whose quantity now exceeds stock (or are out of stock) stay, flagged `is_purchasable = false` with an `issue` and a notice, and `can_checkout` becomes false.
   - `mergeGuestIntoUser(Cart $guest, User $user): Cart`: no customer cart → the guest cart is adopted (`user_id` set, `expires_at` NULL, token kept); otherwise quantities of the same product are summed and capped at `maxQuantity()` (min(99, stock) when tracked), unavailable products are skipped, and the guest cart is deleted. Customer-owned "guest" carts are never merged.
   - `maxQuantity(Product): int`, `isPurchasableProduct(Product): bool`, `pruneGuestCarts(int $days = 30): int`.
4. **`Modules\Cart\DataTransferObjects\CartSummary`** (readonly): `token`, `lines` (list of `CartLine`), `subtotal` (Σ regular × qty), `discountTotal` (subtotal − items total), `itemsTotal` (Σ selling × qty), `deliveryFee`, `payable` (items total + delivery fee), `notices`; all amounts are `Money`. Methods `count()` (units), `isEmpty()`, `canCheckout()`, `toArray()` (decimal strings: `token, items[], count, lines_count, subtotal, discount_total, items_total, delivery_fee, payable, can_checkout, notices[]`). **`CartLine`**: `itemId, product, quantity, unitRegular, unitSelling, unitDiscount, discountPercentage, lineSubtotal, lineDiscount, lineTotal, availability (StockAvailability), maxQty, isPurchasable, issue`; `toArray()` exposes product `{id, name, slug, sku, image (thumb URL)}`, never `cost_price`.
5. **Delivery quote contract `Modules\Cart\Contracts\DeliveryQuoter`**: `quote(Money $itemsTotal, ?string $zone = null): Money`. The cart calls it with the items total and no zone (an empty cart is always 0.00 and the quoter is not called). The default binding (`bindIf` in `CartServiceProvider::register()`) is `Modules\Cart\Support\SettingsDeliveryQuoter`: 0 when `delivery.free_delivery_threshold` is set and reached; the zone fee when `delivery.location_based_enabled` and a zone is given; else `delivery.default_fee`. **Phase 05 must `$this->app->bind(DeliveryQuoter::class, …)` to an adapter over `DeliveryFeeService::quote()`** so the cart estimate and checkout agree (the cart label says "estimate"; checkout computes the stored fee with the real zone).
6. **Login merge**: `Modules\Cart\Listeners\MergeGuestCartOnLogin` on `Illuminate\Auth\Events\Login` (registered in the module `EventServiceProvider`), web guard and `App\Models\User` only: merges the session's guest cart and forgets `cart_token`. The API merges on the first cart request that carries both a bearer token and `X-Cart-Token`.
7. **Web endpoints** (`Modules/Cart/routes/web.php`, `web` group so CSRF applies, middleware `storefront.open` + `throttle:60,1`; controller `Modules\Cart\Http\Controllers\CartController`):
   - `GET /cart` `shop.cart.index` → minimal working Blade `cart::index` (lines, qty update/remove forms, totals, notices, validation errors, flash; "Checkout" link appears only when `Route::has('shop.checkout')` and `can_checkout`). Phase 10 restyles it.
   - `GET /cart/summary` `shop.cart.summary` → JSON.
   - `POST /cart/items` `shop.cart.items.store` (`product_id`, `quantity` 1-99, default 1), `PATCH /cart/items/{item}` `shop.cart.items.update` (`quantity` 0-99), `DELETE /cart/items/{item}` `shop.cart.items.destroy`. With `expectsJson()` they return `{success, message, data: <summary>, meta: {count}}`; otherwise redirect back (fallback `shop.cart.index`) with `message` / `alert-type` flash. Form Requests `AddCartItemRequest`, `UpdateCartItemRequest`.
   - Guests: the session key `cart_token` holds the token. Logged-in customers always use their persistent cart.
8. **API endpoints** (`Modules/Cart/routes/api.php`, names `api.v1.cart.*`, public, `throttle:60,1`; `Modules\Cart\Http\Controllers\Api\V1\CartApiController` with `App\ApiResponseTrait` and `Modules\Cart\Transformers\CartResource`): `GET /api/v1/cart`, `POST /api/v1/cart`, `PUT /api/v1/cart/{item}`, `DELETE /api/v1/cart/{item}`. The cart comes from `X-Cart-Token`; `auth('api')->user()` is used when a valid Passport token is sent (not required). The token is returned in `data.token` and the `X-Cart-Token` response header (null / absent when no cart exists yet). An item outside the resolved cart → 404 `Resource not found.`. Phase 12 may move these routes but should keep the controller.
9. **Scheduled cleanup**: `cart:prune {--days=30}` (`Modules\Cart\Console\PruneCartsCommand`) deletes guest carts with no activity for 30 days or past `expires_at` (customer carts are never pruned); registered in `CartServiceProvider::$commands` and scheduled daily at 03:30 via `configureSchedules()` (visible in `php artisan schedule:list`).

**Files created**
- `Modules/Cart/app/Models/{Cart,CartItem}.php`, `app/Services/CartService.php`, `app/Contracts/DeliveryQuoter.php`, `app/Support/SettingsDeliveryQuoter.php`, `app/DataTransferObjects/{CartSummary,CartLine}.php`, `app/Listeners/MergeGuestCartOnLogin.php`, `app/Console/PruneCartsCommand.php`, `app/Http/Controllers/CartController.php`, `app/Http/Controllers/Api/V1/CartApiController.php`, `app/Http/Requests/{AddCartItemRequest,UpdateCartItemRequest}.php`, `app/Transformers/CartResource.php`, `app/Providers/{CartServiceProvider,EventServiceProvider,RouteServiceProvider}.php`
- `Modules/Cart/database/migrations/2026_12_16_000500_create_carts_tables.php`, `database/factories/{CartFactory,CartItemFactory}.php`, `database/seeders/CartDatabaseSeeder.php` (scaffold, empty)
- `Modules/Cart/resources/views/index.blade.php`, `routes/{web,api}.php`
- `Modules/Cart/tests/Feature/{CartWebTest,CartApiTest,CartServiceTest}.php`
- Scaffold: `module.json`, `composer.json`, `config/config.php`, `package.json`, `vite.config.js`, `resources/assets/*`

**Files modified**
- `modules_statuses.json` (see Shared-file edits).

**Test results**
- `php artisan test Modules/Cart`: **35 passed (303 assertions)**: guest add (web JSON + form redirect + page render; API with token header), summing into one line, reads never create carts, qty 0 removes (web PATCH and API PUT), DELETE removes, over-stock 422 (add, sum, update; form gets session errors), out-of-stock 422, untracked allows 99 and rejects 100 / 99+1, stock drop flagged (`can_checkout` false), live re-pricing after a price change and client `price`/`selling_price`/`unit_price` ignored (no price column exists), inactive product / soft-deleted product / inactive category dropped with notices and rows deleted, unavailable product ids 422, another cart's item 404 (web and API, with and without a cart), customer token not usable by guests, login merges (3 + 4 capped at stock 5, extra lines kept, guest cart deleted, session token forgotten), login adopts the guest cart when the customer has none, persistent cart across sessions, API bearer user uses the persistent cart and merges the guest token, delivery fee from settings + free threshold + zone fees, custom `DeliveryQuoter` binding honoured, Money exactness on paisa values, merge caps at 99 and skips inactive products, `clear()`, `cart:prune` (old + expired guest carts deleted, recent and customer carts kept), throttle 60/min → 429.
- Full `php artisan test`: **236 passed (1298 assertions)**, 0 failures.
- `php artisan route:list --except-vendor`: 97 routes, no errors; 9 new (`shop.cart.*` 5, `api.v1.cart.*` 4). `php artisan schedule:list` shows `cart:prune` daily 03:30.
- Pint ran on `Modules/Cart`. No Vite assets were touched (inline CSS in the temporary Blade view), so `npm run build` was not needed.

**Open issues / notes for later phases**
- **Phase 05 (Order)**: bind `Modules\Cart\Contracts\DeliveryQuoter` to a `DeliveryFeeService`-backed implementation. Checkout should get the cart with `CartService::resolve($user, $token, create: false)`, read lines via `summary()` only for display, re-price/lock products itself, and empty the cart with `CartService::clear($cart)` after commit (Order must not write `cart_items` directly). Web token: `session(CartService::SESSION_KEY)`; API token: header `CartService::HEADER`.
- **Phase 10 (Storefront)**: restyle `cart::index`; the drawer/fly-to-cart JS can use `POST /cart/items` with `Accept: application/json` (CSRF token from the `csrf-token` meta tag) and read `meta.count` / `data.count` for the badge. `shop.cart.*` already carries `storefront.open`.
- **Phase 12 (API)**: the cart routes live in `Modules/Cart/routes/api.php`; docs should mention `X-Cart-Token` (request and response header) and `data.token`.
- Inactive/deleted products are removed from the cart (not just hidden) the first time a summary is built after the change, so re-activating a product does not bring it back.
- The CSRF protection of the web endpoints is provided by the `web` group; Laravel skips CSRF checks in tests, so it is not asserted by a test.

**Next step:** phase 05 (Order core + checkout).

### Phase 05: Order core + checkout (done)

This phase was resumed after an interrupted run. The existing migrations, models, enums, services, events, listeners, policy, requests and providers were reviewed and kept (they matched the prompt); the scaffold `OrderController` routes (which broke `route:list`) were replaced, and the controllers, views, API resource and tests were added.

**Implemented**

1. **Module `Modules/Order`**: models `Order` (`ZONES`, `customer()`, `items()`, `histories()`, `notes()`, scopes `ownedBy`/`status`, `maskedPhone()`, `zoneLabel()`, `paymentMethodLabel()`, `trackingUrl()`), `OrderItem` (`unit_cost`/`line_cost` hidden), `OrderStatusHistory` (`isStatusChange()`, `type()`), `OrderNote`. Factories `OrderFactory` (`forCustomer()`, `status()`, `phone()`), `OrderItemFactory`.
2. **Enums**: `OrderStatus` (`label()`, `color()`, `allowedTransitions()`, `canTransitionTo()`, `isFinal()`, `timestampColumn()`, `options()`), `PaymentStatus` (`label()`, `color()`), `PaymentMethod` (`cod`, `online`; `labelFor()`). `orders.payment_method` stays a plain string so phase 06 can add ids.
3. **`DeliveryFeeService implements Modules\Cart\Contracts\DeliveryQuoter`**: `quote(Money $itemsTotal, ?string $zone)` (free threshold → location-based zone fee (no zone → default) → default), `zones()` (empty when location fees are off), `locationBased()`, `defaultFee()`, `freeThreshold()`, `isValidZone()`. **Bound** as `DeliveryQuoter` (`bind`, overriding Cart's `bindIf`), so the cart estimate and checkout agree.
4. **`OrderNumberGenerator::next(?Carbon)`**: `ORD-YYYYMM-#####`, per-month counter row in `order_number_sequences` read with `lockForUpdate()` inside a (nested) transaction; `insertOrIgnore` for the first row of a month (SQLite-safe). `pattern()` regex for tests.
5. **`CheckoutService::place(CheckoutData, ?User, Cart): Order`** (CLAUDE.md §7): guest checkout setting (`AuthenticationException` when disabled), idempotency (existing order returned; a key owned by another customer → 422; unique-index race caught and resolved), payment method via `PaymentMethodResolver`, zone validation, then one `DB::transaction`: cart lines summed per product, products locked `lockForUpdate()` and re-priced (`Money`, `PricingService::discountFor()`, `cost_price` snapshot), unavailable products → 422 `items`, short stock → `OrderStockException` (422, `items` messages + `$products` details), order + item snapshots, `InventoryService::deduct()` (type `sale`), `ProductService::incrementSoldCount()`, history `null → pending`. After commit: `CartService::clear($cart)` (fail-safe) and `OrderPlaced`. COD → `unpaid`; online → `pending` (phase 06 does the redirect / payment row).
   - `CheckoutData::fromArray()` normalises the phone with `PhoneNormalizer` and carries name, address, zone, payment_method, note, idempotency_key, ip, user agent (255).
   - `Modules\Order\Contracts\PaymentMethodResolver` (`isAvailable()`, `available()`), default `Support\SettingsPaymentMethodResolver` bound with `bindIf`: `cod` ← `checkout.cod_enabled`; `online` ← `checkout.online_payment_enabled` **and** `payment.gateway = sslcommerz` with both SSLCommerz secrets saved. **Phase 06 must `bind()` its own implementation.**
6. **`OrderStateMachine::transition(Order, OrderStatus $to, Actor, ?note, array $context)`**: locks the row, validates (`InvalidOrderTransition`, HTTP 422), sets the timestamp column, side effects, history row, all in one transaction; `OrderStatusChanged` (implements `ShouldDispatchAfterCommit`) is dispatched after commit.
   - cancelled: `OrderService::restoreStock(CancelRestore)` once (guarded by `stock_restored_at` under lock; also decrements `sold_count`); a `pending` payment becomes `failed`.
   - returned: `context['restock'] === true` → `restoreStock(ReturnRestock)` once.
   - confirmed: `context['delivery_fee']` (Money|string) overrides the fee, `grand_total` recomputed with Money, history meta `{delivery_fee:{old,new}, grand_total:{old,new}, fee_reason}`. Passing a fee on any other transition throws `InvalidArgumentException`.
   - `Modules\Order\Support\Actor` (`admin()`, `customer()`, `guest()`, `system()`, `courier()`, `payment()`, `from()`), stored as `changed_by_type`/`changed_by_id`.
7. **`OrderService`**: `findByTrackingToken()`, `findForLookup(orderNumber, phone)` (both must match; phone normalised), `updateDeliveryFee(Order, Money, Actor, ?reason)` (pending/confirmed only, else `DeliveryFeeChangeNotAllowed` 422; history from = to = current status, `meta.type = fee_change`), `applyDeliveryFee()`, `restoreStock()`, `recordHistory()`, `addNote(Order, Admin, body)`, `lock()`.
8. **Storefront endpoints** (`Modules/Order/routes/web.php`, `web` group + `storefront.open`; controllers `CheckoutController`, `OrderSuccessController`, `TrackingController`):
   - `GET /checkout` `shop.checkout` → `order::checkout.create` (minimal working form: name, mobile, address, zone select only when location fees are on, payment radios for available methods, optional note, hidden UUID `idempotency_key` regenerated per page load, order summary from `CartService::summary()`, "Place order · ৳X", inline JS live fee via the quote endpoint, button disabled while submitting). Empty cart → redirect to `shop.cart.index`; guest with guest checkout off → `login`. Customers are prefilled from `AddressService::defaultFor()`.
   - `POST /checkout` `shop.checkout.store` (`throttle:checkout` = 10/min per IP) with `PlaceOrderRequest` (name ≤100, BD mobile, address ≤500, zone required when location-based, payment_method in the available list, note ≤500, idempotency_key). Redirects to `/order/success/{token}`; JSON requests get 201 `{data: OrderTrackingResource, meta: {redirect}}`; a 401 JSON / login redirect when guests are not allowed.
   - `GET /checkout/quote?zone=` `shop.checkout.quote` (60/min) → `{zone, items_total, delivery_fee, payable, free_delivery_threshold}` for the session cart (0.00 when empty).
   - `GET /order/success/{token}` `shop.order.success` → order number, items, subtotal, discount, delivery fee, total, payment method/status and the tracking link.
   - `GET /track/{token}` `shop.track` (60/min) → status, timeline (status changes only; staff notes hidden), items, totals, masked phone, area, courier block from `ShipmentTrackingProvider` (default `NoShipmentTracking` returns null; **phase 07 binds its own**). Unknown or malformed token → 404.
   - `GET /track` `shop.track.lookup` (`throttle:order-tracking` = 10/min per IP): shows the form; with `order_number` + `phone` it redirects to the token URL only when both match, else one generic "could not find" message.
   - Views: `order::layouts.shop` (temporary inline-CSS shell), `checkout.{create,success}`, `track.{show,lookup}`, `partials.{items,totals}`. **Phase 10 restyles them.**
9. **API**: `Modules\Order\Transformers\OrderTrackingResource` (order number, placed_at, status, payment method/status, `customer.phone_masked`, `customer.area`, items (name, sku, qty, unit_price, line_total), totals, timeline, shipment, tracking_url; never the full phone, address, name, costs, notes or request info) and the public `GET /api/v1/track/{token}` `api.v1.track.show` (`storefront.open`, `throttle:api`, 404 in the §5 contract).
10. **Account integration**: `OrderPolicy::view` (owner only) registered with `Gate::policy`; account order detail authorises through it. `Modules\Order\Support\EloquentClaimableOrders` **bound** as `Modules\User\Contracts\ClaimableOrders` (only `customer_id IS NULL` + exact normalised phone; idempotent).
11. **Notifications** (module `EventServiceProvider`): `SendOrderPlacedNotifications` (queues `SendSmsJob` when `notification.order_confirmation_sms`; on-demand queued mail `NewOrderAdminNotification` when `notification.admin_new_order_email` and `admin_notify_email` is a valid address) and `SendOrderStatusSms` (`notification.order_status_sms`). Every listener catches and logs errors.

**Files created**
- `Modules/Order/app/{Contracts/PaymentMethodResolver,Contracts/ShipmentTrackingProvider,DataTransferObjects/CheckoutData,Enums/OrderStatus,Enums/PaymentStatus,Enums/PaymentMethod,Events/OrderPlaced,Events/OrderStatusChanged,Exceptions/InvalidOrderTransition,Exceptions/OrderStockException,Exceptions/DeliveryFeeChangeNotAllowed}.php`
- `Modules/Order/app/{Models/Order,Models/OrderItem,Models/OrderStatusHistory,Models/OrderNote,Policies/OrderPolicy,Notifications/NewOrderAdminNotification,Listeners/SendOrderPlacedNotifications,Listeners/SendOrderStatusSms}.php`
- `Modules/Order/app/Services/{CheckoutService,DeliveryFeeService,OrderNumberGenerator,OrderService,OrderStateMachine}.php`, `app/Support/{Actor,EloquentClaimableOrders,SettingsPaymentMethodResolver,NoShipmentTracking}.php`
- `Modules/Order/app/Http/Controllers/{CheckoutController,OrderSuccessController,TrackingController,Api/V1/OrderTrackingApiController}.php`, `app/Http/Requests/{PlaceOrderRequest,DeliveryQuoteRequest,TrackOrderLookupRequest}.php`, `app/Transformers/OrderTrackingResource.php`, `app/Providers/{OrderServiceProvider,EventServiceProvider,RouteServiceProvider}.php`
- `Modules/Order/database/migrations/2026_12_16_00060{0-4}_*.php`, `database/factories/{OrderFactory,OrderItemFactory}.php`, `database/seeders/OrderDatabaseSeeder.php` (scaffold, empty)
- `Modules/Order/resources/views/{layouts/shop,checkout/create,checkout/success,track/show,track/lookup,partials/items,partials/totals}.blade.php`, `routes/{web,api}.php`, `config/config.php` (scaffold)
- Tests: `Modules/Order/tests/Feature/{CheckoutTest,OrderStateMachineTest,DeliveryFeeAndNumberingTest,TrackingTest,AccountOrdersTest,OrderNotificationsTest}.php`, `tests/Support/OrderTestHelpers.php`
- Scaffold: `module.json`, `composer.json`, `package.json`, `vite.config.js`, `resources/assets/*`

**Files modified**: see Shared-file edits (`modules_statuses.json`, the User module's account order controller method and views).

**Test results**
- `php artisan test Modules/Order`: **47 passed (341 assertions)**. Covers SPEC P18 #3, 6, 7, 8, 10, 11, 12, 13, 14, 15, 22: guest checkout with name/phone/address (order, snapshots incl. cost, sale movements, sold_count, history, cart cleared, event, success page); fresh idempotency key per page load; COD disabled 422; online disabled / enabled-without-gateway 422; online → payment pending; service-level method check; validation (name, BD phone, address, zone required/invalid when location-based); client prices ignored; product edit leaves items unchanged; delivery setting change leaves the order fee unchanged; duplicate idempotency key (HTTP + service) → same order, stock deducted once, one event; another customer's key rejected; two sequential checkouts for the last unit (second fails with `OrderStockException`, stock 0, one movement); stock drop → 422 `items`; untracked products not deducted; empty cart 422; guest checkout disabled → login/401, customer checkout works; quote endpoint; checkout throttle 429; allowed transitions; pending → delivered throws 422 with no change; happy path timestamps/history/events, delivered stays unpaid; cancel restores once (re-cancel throws, restore again false), sold_count undone; pending online payment → failed on cancel; confirm with fee override (grand_total + history meta); fee override only on confirm; return restock only when asked and once; `updateDeliveryFee` (fee_change history, blocked after shipped); notes; fee rules (default, zone, free threshold, zones()); DeliveryQuoter binding; order number format, monthly sequence and uniqueness; tracking by token (masked phone, no address or staff notes), wrong token 404 (web, success, API), lookup mismatch/unknown/validation/match (any phone format, case-insensitive number), lookup throttle 429, API resource without phone/address/costs, courier block via a bound provider; account list/detail/404 for another customer, policy, ClaimableOrders attach rules; notifications off/on/fail-safe.
- Full `php artisan test`: **281 passed, 2 skipped (1634 assertions)**, 0 failures. (The skip `GuestOrderClaimServiceTest::test_null_implementation_is_bound_until_the_order_module_exists` is expected now that the Order module binds its own implementation.)
- `php artisan route:list --except-vendor`: 104 routes, no errors (7 new: `shop.checkout`, `shop.checkout.store`, `shop.checkout.quote`, `shop.order.success`, `shop.track.lookup`, `shop.track`, `api.v1.track.show`). The scaffold `OrderController` resource routes are gone.
- Pint ran on `Modules/Order` and the edited User controller. No Vite assets were touched (inline CSS/JS in Blade), so `npm run build` was not needed.

**Open issues / notes for later phases**
- **Phase 06 (Payment)**: `bind(PaymentMethodResolver::class, …)` to the gateway registry; listen to `OrderPlaced` to create the payment row (CLAUDE.md §7 step 4) and, for `online`, start the gateway session (the checkout currently redirects every order to the success page, which shows "online payment has not been completed yet"); listen to `OrderStatusChanged` for cancel (the state machine already sets a `pending` payment to `failed`).
- **Phase 07 (Courier)**: `bind(ShipmentTrackingProvider::class, …)` returning `{provider, tracking_code, status, tracking_url}`; the tracking page and `OrderTrackingResource` already render it. Move orders through `OrderStateMachine::transition(..., Actor::courier())`.
- **Phase 08 (Admin orders)**: use `OrderStateMachine`, `OrderService::updateDeliveryFee()/addNote()`; `NewOrderAdminNotification` links to `admin.orders.show` once that route exists.
- **Phase 10 (Storefront)**: restyle `order::checkout.*`, `order::track.*` (replace `order::layouts.shop`); keep the hidden `idempotency_key`, field names and `shop.checkout.quote` contract. The cart page's "Checkout" link now appears (`shop.checkout` exists).
- **Phase 12 (API)**: an API checkout should accept the idempotency key from a header and call `CheckoutService::place()` with the cart from `X-Cart-Token`; reuse `OrderTrackingResource` (public) and add a customer order resource.
- The dev site could not be smoke-tested over HTTP (it is not served at `hasanshop.test`/`APP_URL=http://localhost` from this shell, and `APP_KEY` is still empty); all behaviour is covered by feature tests.
- MySQL concurrency (two simultaneous checkouts) relies on `lockForUpdate()` + the conditional stock update in `InventoryService`; SQLite tests can only exercise the sequential case.

**Next step:** phase 06 (Payment module), then 07/08.

### Phase 06: Payment module (done)

**Implemented**

1. **Module `Modules/Payment`** (`module:make`; the scaffold controller, views and stub routes were removed). Models `Payment` (`order()` incl. trashed orders, `collectedBy()`, `transactions()`, `money()`, `methodLabel()`) and `PaymentTransaction` (payloads hidden from serialisation); enums `PaymentRecordStatus` (pending/completed/failed/refunded) and `TransactionStatus` (pending/verified/failed/rejected); factories `PaymentFactory` (`pending()`), `PaymentTransactionFactory`.
2. **Contract `Contracts\PaymentGateway`**: `id()`, `label()`, `isConfigured()`, `isOnline()`, `initiate(Order, Payment): RedirectResult|InlineResult`, `verify(array): VerificationResult`, `handleIpn(Request): VerificationResult`. Value objects in `app/Support`: `RedirectResult(url, transactionId)`, `InlineResult(message)`, `VerificationResult` (status constants `valid|already_processed|missing_data|unknown_transaction|invalid|amount_mismatch|currency_mismatch|gateway_error|not_configured`).
3. **`Services\PaymentGatewayManager implements Modules\Order\Contracts\PaymentMethodResolver`**: driver registry (`extend(id, Closure)`, `gateway(id)`, `has()`, `all()`), `onlineGateway()` (enabled + selected + configured), `selectedOnlineGateway()`, `forOrder(Order)`. `available()` returns the checkout methods: `cod` when `checkout.cod_enabled`; `online` ("Online payment (SSLCommerz)") when `checkout.online_payment_enabled` **and** `payment.gateway` names a registered online driver **and** it `isConfigured()`. **Bound** in `PaymentServiceProvider::register()` with `bind(PaymentMethodResolver::class, …)`, replacing Order's `bindIf` default. `orders.payment_method` stays `cod|online`; `payments.method` stores the real driver id (`cod`, `sslcommerz`, `manual`).
4. **`Gateways\CashOnDelivery`** (`cod`): always configured; `initiate()` returns an `InlineResult`; it has no callbacks.
5. **`Gateways\SslCommerzGateway`** (`sslcommerz`), per the official v4 docs:
   - Sandbox `https://sandbox.sslcommerz.com` / live `https://securepay.sslcommerz.com` (setting `payment.sandbox`). `isConfigured()` = store id **and** store password saved.
   - `initiate()`: creates a pending `payment_transactions` row (`tran_id = {order_number}-{attempt}`, unique), then `POST /gwprocess/v4/api.php` (form) with store_id, store_passwd, total_amount (= grand_total), currency BDT, tran_id, success/fail/cancel/ipn URLs, cus_name, cus_email (customer email → store email → `noreply@{app host}`, because SSLCommerz requires it), cus_phone, cus_add1, cus_city, cus_country, shipping_method NO, num_of_item, product_name, product_category, product_profile general, value_a = order number. Accepts only `status = SUCCESS` with an https `GatewayPageURL`; otherwise the transaction becomes `failed` and `PaymentInitiationFailed` is thrown. The stored request payload has the password removed.
   - `verify()`: no `tran_id` → rejected; unknown tran_id → rejected; **no `val_id` → rejected without calling anything**; transaction not pending → `already_processed`; then `GET /validator/api/validationserverAPI.php?val_id&store_id&store_passwd&format=json`. Accepted only when status is `VALID|VALIDATED`, the response tran_id equals ours, the currency (`currency_type`/`currency`) is BDT, and the amount (`currency_amount`/`amount`) equals both the transaction amount and the order grand_total (compared with `Money`). The posted status/amount are never read. `handleIpn()` = `verify($request->all())`.
6. **`Services\PaymentService`** (owns `payments`, `payment_transactions` and the payment columns of `orders`):
   - `initiate(Order)`: COD → inline; online → requires `canPayOnline()` (method online, order pending, payment_status pending) and an available gateway, then `ensurePendingPayment()` (one pending `payments` row per order, method/amount kept in sync) and `gateway->initiate()`.
   - `handleCallback(gatewayId, data)` / `handleIpn(gatewayId, Request)` → `apply(VerificationResult)`: in one transaction it locks the transaction, payment and order rows; the transaction must still be pending; the order must not be cancelled or already paid; the payment must still be pending; the amount must equal grand_total. Then: transaction `verified` (val_id, response, verified_at), payment `completed` (paid_at, reference = bank_tran_id), order `paid_amount` / `payment_status = paid`, a history row (`changed_by_type = payment`, from = to, `meta.type = payment`) and `PaymentRecorded` (after commit). A verified payment that cannot be applied marks the transaction `rejected` and logs a warning (manual refund/review). Amount/currency mismatches are also `rejected`; INVALID answers keep the transaction pending (a forged val_id cannot kill a real attempt).
   - `recordCollection(Order, Money, Carbon, Admin, ?note)`: amount > 0, date not in the future, order not cancelled, amount ≤ outstanding (all `ValidationException` 422); under the order lock creates a completed payment (`cod`, or `manual` for non-COD orders) with `collected_by_admin_id`, updates `paid_amount` and `payment_status` (`partially_paid` / `paid`), writes a history row and dispatches `PaymentRecorded`.
   - `markRefunded(Payment, Admin, ?note)`: completed payments only (`PaymentNotAllowed` 422); payment → refunded; order `paid_amount` reduced; status re-derived (`refunded` when it reaches 0, else partially paid/paid); history row; `PaymentRefunded`. It only records a refund made outside the system (no gateway refund API call).
   - `outstanding(Order): Money`, `deriveStatus()`, `failPendingPayments(Order, reason)`, `canPayOnline()`, `canSwitchToCod()`, `switchToCod(Order)` (pending online order with nothing paid and COD available → payment_method `cod`, payment_status `unpaid`, pending payment failed, history row).
7. **Listeners** (module `EventServiceProvider`): `CreatePendingOnlinePayment` on `OrderPlaced` (online orders get their pending payment row; COD orders get rows only when a collection is recorded) and `FailPendingPaymentsOnCancel` on `OrderStatusChanged` → cancelled (the state machine already sets `orders.payment_status = failed`).
8. **Checkout integration / customer pages** (`routes/web.php`, `storefront.open`): checkout now redirects online orders to `GET payment/{token}/start` (`shop.payment.start`, 10/min), which starts the gateway session and redirects to `GatewayPageURL`. `GET payment/{token}` (`shop.payment.show`) is the retry page (`?result=failed|cancelled|unverified` message, "Pay ৳X with SSLCommerz" → `POST payment/{token}/pay` `shop.payment.pay`, and "Pay with cash on delivery instead" → `POST payment/{token}/cod` `shop.payment.cod` only when COD is enabled). Paid or COD orders redirect to the success page. View `payment::pay.show` uses `order::layouts.shop` (**phase 10 restyles it**).
9. **Gateway callbacks**: `POST payment/sslcommerz/{success,fail,cancel}` (`payment.sslcommerz.*`, 60/min) live in `routes/callbacks.php`, registered **outside the `web` group** (no CSRF and no session) instead of `validateCsrfTokens(except:)`: this has the same CSRF effect without editing `bootstrap/app.php`, and it also stops the cross-site POST (which arrives without the SameSite=Lax session cookie) from starting a fresh session that would overwrite the customer's cookie. All three re-verify through `handleCallback()` and answer `303` → success page (paid) or the retry page; an unknown/missing tran_id gets a plain 400. `POST webhooks/sslcommerz/ipn` (`webhooks.sslcommerz.ipn`, `api` group, 120/min) returns 200 `{status: valid|already_processed}`, 404 unknown transaction, 422 otherwise.
10. **Admin**: `GET admin/payments` (`admin.payments.index`, `payments.view`) with filters (order number, method, status, from/to on paid date, else created date), stat cards (collected, refunded, pending online, count; sums in SQL as `SUM(ROUND(amount*100))` paisa) and a paginated table with a "Refunded" action. `POST admin/payments/orders/{order}/collect` (`admin.payments.collect`, `payments.collect`; JSON → 201 with paid/outstanding/status; web → back with toastr, errors in the `collectPayment` bag). `POST admin/payments/{payment}/refund` (`admin.payments.refund`, `payments.collect`). Partial **`payment::admin.partials.collect-modal`** (`['order' => $order]`, modal id `collectPaymentModal`, shows total/collected/outstanding, amount prefilled with the outstanding balance plus a "Full amount" button, date ≤ today, note; reopens itself on validation errors). Sidebar entry "Payments".
11. **Settings**: the Payment settings page already had the gateway select (None / SSLCommerz), the encrypted store id and password, and the sandbox toggle (phase 01), so nothing was changed in `Modules/Setting`.

**Files created**
- `Modules/Payment/app/{Contracts/PaymentGateway,Enums/PaymentRecordStatus,Enums/TransactionStatus,Events/PaymentRecorded,Events/PaymentRefunded,Exceptions/PaymentInitiationFailed,Exceptions/PaymentNotAllowed}.php`
- `Modules/Payment/app/{Gateways/CashOnDelivery,Gateways/SslCommerzGateway,Services/PaymentGatewayManager,Services/PaymentService,Support/RedirectResult,Support/InlineResult,Support/VerificationResult,Listeners/CreatePendingOnlinePayment,Listeners/FailPendingPaymentsOnCancel,Models/Payment,Models/PaymentTransaction}.php`
- `Modules/Payment/app/Http/Controllers/{PaymentPageController,SslCommerzController,Admin/PaymentController}.php`, `app/Http/Requests/{RecordCollectionRequest,RefundPaymentRequest,PaymentIndexRequest}.php`, `app/Providers/{PaymentServiceProvider,EventServiceProvider,RouteServiceProvider}.php`
- `Modules/Payment/database/migrations/2026_12_16_00070{0,1}_*.php`, `database/factories/{PaymentFactory,PaymentTransactionFactory}.php`
- `Modules/Payment/resources/views/{pay/show,admin/index,admin/partials/collect-modal}.blade.php`, `routes/{web,callbacks,webhooks,api}.php` (api.php is empty)
- Tests: `Modules/Payment/tests/Feature/{PaymentGatewayManagerTest,SslCommerzPaymentTest,CodCollectionTest}.php`, `tests/Support/PaymentTestHelpers.php`
- Scaffold: `module.json`, `composer.json`, `package.json`, `vite.config.js`, `config/config.php`, `resources/assets/*`, `database/seeders/PaymentDatabaseSeeder.php`

**Files modified**: see Shared-file edits (`modules_statuses.json`, Order `CheckoutController::store()` redirect, Order success view link, admin sidebar).

**Test results**
- `php artisan test Modules/Payment`: **32 passed (212 assertions)**. Covers SPEC P18 #6, 7, 18 and the prompt's list: `available()` hides COD when disabled; hides online when disabled, unconfigured (missing password) or no gateway selected; the manager replaces the Order resolver; checkout with an unavailable/unknown method → 422 and no order; the checkout page lists only available methods; online checkout → pending payment row → `shop.payment.start` → gateway URL, request fields checked with `Http::assertSent`, the password not stored; live URL + new tran_id per retry; a rejected session → retry page with error, transaction failed; INVALID validation → not paid; VALID with the wrong amount → not paid (rejected); wrong currency → not paid; VALID with the right amount → paid once, replayed success POST and IPN create no duplicate transaction/payment, validation API called exactly once, one `PaymentRecorded`, a payment history row; a forged success POST without val_id → rejected without calling the API; unknown tran_id → 400; fail/cancel → retry page, nothing changed; IPN → paid; callbacks are outside the `web` group; switch to COD (and a late valid callback is then rejected); switch refused when COD is disabled; cancel → pending payments failed and a late payment rejected, retry blocked; not configured → clean "not available" message and no HTTP; COD: starts unpaid with no payment row; partial → `partially_paid`, then the rest → `paid`; over-collection, 0 and negative rejected; future date and cancelled order rejected; **delivered does not set paid**; refund recalculation; admin collect route (web + JSON, error bag), permissions (guest → admin login, viewer cannot collect, no permission → 403); index filters and totals; refund route; the collect modal partial renders.
- `php artisan test Modules/Order`: 47 passed (unchanged).
- Full `php artisan test`: **313 passed, 2 skipped (1846 assertions)**, 0 failures (phase 07 was running in parallel; the count includes whatever of its tests existed at that moment).
- `php artisan route:list --except-vendor`: 123 routes, no errors (11 new: `shop.payment.{show,start,pay,cod}`, `payment.sslcommerz.{success,fail,cancel}`, `webhooks.sslcommerz.ipn`, `admin.payments.{index,collect,refund}`).
- Pint ran on `Modules/Payment` and the edited `CheckoutController`. No Vite assets were touched, so `npm run build` was not needed.

**Credentials needed for live SSLCommerz testing** (enter in Admin → Settings → Payment, then switch on Checkout → Online payment):
- SSLCommerz **store ID** and **store password** (sandbox: register at https://developer.sslcommerz.com/registration/; live: from the SSLCommerz merchant panel), and the **sandbox toggle** (on for sandbox credentials, off for live).
- In the SSLCommerz merchant panel set the **IPN URL** to `{APP_URL}/webhooks/sslcommerz/ipn`. The site must be reachable over public HTTPS for the success/fail/cancel callbacks and IPN; `APP_URL` must be the public URL because the callback URLs are built with `route()`.
- `APP_KEY` must be set (`php artisan key:generate`) before saving the encrypted credentials (see Outstanding errors).

**Open issues / notes for later phases**
- **Phase 08 (Admin orders)**: on the order page embed `@can('payments.collect') @include('payment::admin.partials.collect-modal', ['order' => $order]) @endcan` and a button with `data-bs-toggle="modal" data-bs-target="#collectPaymentModal"`; list the order's payments with `Modules\Payment\Models\Payment::where('order_id', …)`; show outstanding via `PaymentService::outstanding()`. The payments list links order numbers to `admin.orders.show` once it exists (`Route::has` guard). Payment events appear in `order_status_histories` as from = to rows with `meta.type = payment` (hide or label them in the timeline).
- **Phase 09 (Reports)**: "collected payments" = `payments` with status `completed` and `paid_at` in range. A refund changes the row's status to `refunded` (there is no `refunded_at` column), so refunds drop out of the collected sum; `updated_at` is the refund time. Listen to `PaymentRecorded` / `PaymentRefunded` if needed.
- **Phase 10 (Storefront)**: restyle `payment::pay.show` (keep the form actions and the `result` messages); the checkout payment radio for `online` now reads "Online payment (SSLCommerz)".
- **Phase 12 (API)**: an API checkout for `online` should return `shop.payment.start` as the redirect URL (the web controller already does this in `meta.redirect` for JSON requests).
- Gateway refunds are not called through the SSLCommerz refund API; "Refunded" only records a refund made by hand.
- A customer who pays two attempts of the same order (both validated) gets the second one `rejected` with a warning log for manual refund; it is never recorded twice.
- The prompt asked for `validateCsrfTokens(except:)`; the callbacks are instead registered outside the `web` group (see item 9) for the same CSRF effect plus no session overwrite, and `bootstrap/app.php` was not edited.
- Not tested against the real SSLCommerz sandbox (no credentials, and tests must not call real APIs); all HTTP is faked with `Http::fake` + `preventStrayRequests`.

**Next step:** phase 08 (Admin order management) can embed the collect modal; phase 07 continues in parallel.

### Phase 07: Courier (Steadfast) (done)

**Owner setup (required for live use)**
- In admin **Settings → Courier**: switch on "Enable Steadfast", save the **API key**, the **secret key** (both stored encrypted, never shown again), keep the base URL `https://portal.packzy.com/api/v1`, and save a **webhook bearer token** (at least 16 random characters). Press **Test connection** (calls `GET /get_balance` and shows the balance).
- In the **Steadfast panel**, set the webhook callback URL to **`{APP_URL}/webhooks/steadfast`** (route `webhooks.steadfast`; for example `https://your-domain.com/webhooks/steadfast`; the exact URL is shown on Settings → Courier) and set its auth token to the same webhook bearer token (Steadfast sends `Authorization: Bearer <token>`).
- Run the scheduler (`php artisan schedule:run` every minute via cron / Task Scheduler) so `courier:sync` runs every 30 minutes, and a queue worker (`php artisan queue:work`, `database` driver) for `SyncCourierStatusJob`. `php artisan courier:sync --now` checks statuses without a worker.
- Until the API key and secret key are saved (and Steadfast is enabled), the order panel shows "Configure Steadfast in Settings"; manual consignment entry still works.

**Implemented** (`Modules/Courier`, created with `module:make`; the scaffold `CourierController`, its resource routes and the stub views were removed)
1. **Migrations** `courier_shipments` (unique `order_id`+`provider`) and `courier_status_logs` (see Database changes). Models `CourierShipment` (`order()`, `logs()`, scopes `provider()`, `dueForSync()`, `trackingUrl()` = `https://steadfast.com.bd/t/{tracking_code}`, `courierStatusLabel()`, `isBookingInProgress()`), `CourierStatusLog` (append-only). Factory `CourierShipmentFactory` (`booked()`, `forOrder()`).
2. **Enums / support**: `ShipmentStatus` (`booking|booked|failed|manual|cancelled`), `StatusLogSource` (`api|webhook|manual`), `Support\CourierStatus` (Steadfast delivery statuses as strings, labels, `normalize()`, `isFinal()`, `isDelivered()`, `color()`; unknown values are stored and shown as a headline, never rejected), `Support\Redactor` (masks sensitive keys such as `Api-Key`, `Secret-Key`, `Authorization`, `token`, and any occurrence of the saved secrets).
3. **Contract** `Contracts\CourierProvider` (`id()`, `label()`, `isEnabled()`, `isConfigured()`, `book(Order, array $data): BookingResult`, `status(CourierShipment): StatusResult`, `testConnection(): bool`); `Services\CourierManager` resolves providers (`provider()`, `isReady()`, `register()`). `book()` receives the validated booking fields (built by `ShipmentService` from the order snapshot plus the admin's overrides) in addition to the order.
4. **`Steadfast\SteadfastClient`**: Laravel `Http`, `timeout(15)`, `retry(2, 500)` for `ConnectionException` only (an HTTP error reply is never re-sent), never throws (returns `SteadfastResponse` with an admin-safe error: bad credentials 401/403, 429, 5xx, rejected request with the API's first validation message, a body `status` ≠ 200, or a network error). Credentials come from `setting('courier.steadfast_*')` (decrypted) and are only sent as headers; they are never logged, `describeRequest()` stores the headers as `[redacted]`, and every stored body is redacted. `Steadfast\SteadfastProvider` builds the `create_order` body (invoice, recipient_name, recipient_phone, recipient_address, cod_amount as a JSON number, note) and reads `consignment.consignment_id`/`tracking_code`/`status`; `status()` uses `status_by_cid` (falls back to tracking code / invoice); `balance()` for the settings test.
5. **`Services\ShipmentService`**
   - `book(Order, ?Admin, array $overrides = [])`: overrides (`recipient_name`, `recipient_phone` (BD mobile, normalised to 11 digits), `recipient_address` (≤250, the courier limit), `cod_amount`, `note`, `mark_shipped`) are validated. In a DB transaction with the order row locked: existing `booked`/`manual` → returned with no API call; `booking` younger than 2 minutes → 409; `cancelled` → 422; order must be `confirmed` (a `shipped` order may only retry an earlier attempt) → else 422; not enabled/configured → 422 with "Configure it in Settings"; then the row is set to `booking`, `attempts + 1`. The API call happens after commit under `Cache::lock("courier:order:{id}", 30)`. Success → `booked` with consignment id, tracking code, courier status, redacted request/response, `booked_at`; failure → `failed` + friendly `last_error`. Every attempt writes a status log. COD = `grand_total − paid_amount` (0 when fully paid online) via `Money`; note = the customer's delivery instructions (`customer_note`) + " | " + the admin's extra note. **The order is never marked delivered**; it moves to `shipped` only when "Mark as shipped" is ticked (`OrderStateMachine`, actor admin).
   - `retry(CourierShipment, ?Admin)`: re-sends with the fields saved from the last attempt (only `failed` / stale `booking`).
   - `manual(Order, data, ?Admin)`: consignment id + tracking code (+ optional courier status, note, mark shipped) → status `manual`, log source `manual`; refused when an API booking exists (409) or a booking is in flight.
   - `syncStatus(CourierShipment)`: status from the API, then `StatusMapper`; API failures are logged on the shipment and returned (never thrown).
   - `handleWebhook(array)`: finds the shipment by `consignment_id`, then `invoice`; `tracking_update` → log the `tracking_message` only; `delivery_status` → `StatusMapper`.
6. **`Services\StatusMapper::apply()`** (row-locked, logs every call, dispatches `Events\ShipmentStatusUpdated` (after commit) when the courier status changes): `delivered`/`partial_delivered` → order `shipped → delivered` (via `confirmed → shipped` "Steadfast: picked up" when needed), actor **system**, note "Steadfast: delivered" / "Steadfast: partially delivered", `shipment.delivered_at` set; payment status untouched. `cancelled` → shipment `cancelled`, a warning log, and a red alert on the order panel; **the order is not cancelled**. Everything else (pending, in_review, hold, *_approval_pending, unknown, new values) is stored only.
7. **Sync**: `Jobs\SyncCourierStatusJob` (queued, 3 tries, `WithoutOverlapping` per shipment) and `courier:sync` (`--now`, `--limit=200`), scheduled `everyThirtyMinutes()->withoutOverlapping()->onOneServer()` in `CourierServiceProvider::configureSchedules()`: booked/manual shipments with a consignment id, courier status not final, updated and last synced more than 25 minutes ago. Does nothing when Steadfast is not enabled/configured.
8. **Webhook** `POST /webhooks/steadfast` (`webhooks.steadfast`, `api` group so no session or CSRF, `throttle:courier-webhook` = 120/min per IP): `hash_equals` against `courier.webhook_token` (401 when missing/wrong or no token is configured); 422 without `consignment_id`/`invoice`; 404 `{status:"error"}` for an unknown consignment; `{status:"success", message:"Webhook received successfully."}` 200 otherwise.
9. **Admin** (`Modules/Courier/routes/web.php`, `auth:admin`):
   - `GET admin/courier` `admin.courier.index` (`courier.view`): stat cards, filters (search order no./consignment/tracking, booking status, courier status, date from/to), sticky table with tracking links, error text, view-response modal (JSON via `GET admin/courier/shipments/{shipment}` `admin.courier.show`, request/response/logs redacted; a plain page without JS), refresh and retry buttons, "Configure Steadfast in Settings" warning.
   - `POST admin/courier/shipments/{shipment}/refresh` `admin.courier.refresh` (`courier.sync`); `POST admin/courier/orders/{order}/book` `admin.courier.book`, `…/retry` `admin.courier.retry`, `…/manual` `admin.courier.manual` (`courier.book`); `POST admin/courier/test-connection` `admin.courier.test-connection` (`courier.view`). Validation errors use the `courier` error bag.
   - **Partial for phase 08**: `@include('courier::admin.partials.order-panel', ['order' => $order])`. A view composer supplies `$courierShipment`, `$courierProvider`, `$courierReady`, `$courierOutstanding`. It shows the booking state, consignment, tracking link, courier status, COD, attempts, last error, recent updates; "Send to Steadfast" opens a modal with editable name/phone/address/COD/extra note + "Mark the order as shipped after booking"; submit buttons are disabled while sending (and a `booking` row shows a disabled "Booking…" button); retry / "Edit and resend" for failed; refresh for booked/manual; manual entry (collapsible); the courier-cancelled alert; "Configure Steadfast in Settings" when not ready. Buttons are gated with `@can`. It includes `courier::admin.partials.response-modal` (rendered once).
   - Settings → Courier shows `courier::admin.partials.settings-test-connection` (Test connection + webhook URL). Sidebar "Courier" entry.
10. **Public tracking**: `Support\CourierShipmentTracking` is **bound** as `Modules\Order\Contracts\ShipmentTrackingProvider` (booked/manual shipments only: provider, tracking code, courier status label, tracking URL), so `/track/{token}` and `GET /api/v1/track/{token}` show the courier block.

**Files created**: `Modules/Courier/app/{Contracts/CourierProvider,Enums/ShipmentStatus,Enums/StatusLogSource,Events/ShipmentStatusUpdated,Exceptions/CourierException,Jobs/SyncCourierStatusJob,Console/SyncCourierStatusesCommand,Models/CourierShipment,Models/CourierStatusLog}.php`, `app/Services/{CourierManager,ShipmentService,StatusMapper}.php`, `app/Steadfast/{SteadfastClient,SteadfastProvider,SteadfastResponse}.php`, `app/Support/{BookingResult,StatusResult,CourierStatus,Redactor,CourierShipmentTracking}.php`, `app/Http/Controllers/Admin/{ShipmentController,OrderShipmentController,CourierConnectionController}.php`, `app/Http/Controllers/Webhook/SteadfastWebhookController.php`, `app/Http/Requests/{BookShipmentRequest,ManualShipmentRequest,ShipmentFilterRequest}.php`, `app/Providers/{CourierServiceProvider,RouteServiceProvider,EventServiceProvider}.php` (scaffold providers rewritten), `database/migrations/2026_12_16_00080{0,1}_*.php`, `database/factories/CourierShipmentFactory.php`, `resources/views/admin/shipments/{index,show}.blade.php`, `resources/views/admin/partials/{order-panel,response-modal,settings-test-connection}.blade.php`, `routes/{web,webhooks,api}.php` (`api.php` is empty), tests (below), plus scaffold files (`module.json`, `composer.json`, `package.json`, `vite.config.js`, `config/config.php`, `resources/assets/*`, `database/seeders/CourierDatabaseSeeder.php`).

**Files modified**: see Shared-file edits (`modules_statuses.json`, the admin sidebar, the Setting edit view).

**Test results**
- `php artisan test Modules/Courier`: **57 passed (267 assertions)**. Files: `tests/Feature/{ShipmentBookingTest,SteadfastWebhookTest,CourierStatusSyncTest,CourierAdminTest}.php`, `tests/Unit/RedactorAndStatusTest.php`, helper `tests/Support/CourierTestHelpers.php`. All HTTP is `Http::fake`d. Covers: booking stores consignment/tracking/response and sends the right headers and body; booking twice (service and HTTP double click) → one API call and one shipment (P18 #17); in-flight 409; stale booking retried; pending order rejected (and shipped without a prior attempt); API 500 → failed, retry → booked with attempts = 2 (service and admin endpoint, including a body-level validation error); connection error → friendly failure after 2 attempts; booking does not set delivered/paid; mark-as-shipped → shipped only (admin actor); credentials never in request_payload/response_payload/logs (even when echoed back); COD = outstanding (online paid → 0, partial); overrides validated and sent (note = instructions + admin note); too-long address must be shortened; not configured → clean error, no call; manual entry fallback (works with the API off, later booking returns it); manual cannot overwrite an API booking; courier-cancelled not rebooked; permissions (`courier.book`/`courier.sync`/`courier.view`, guest redirect). Webhook: bad/missing token 401, no configured token 401, delivered → shipped order delivered with system history "Steadfast: delivered" (repeat is harmless, payment stays unpaid), confirmed → shipped → delivered, cancelled does not cancel the order, informational/unknown statuses stored only, tracking updates logged, lookup by invoice, 404/422, token not stored. Sync: job mapping (delivered, cancelled, informational), API failure logged, command queues only due shipments, `--now`, not configured, schedule `*/30`. Admin: list + filters, not-configured warning, redacted response JSON/page, refresh, refresh without consignment, the order panel in every state (not configured, send, no permission, booking, booked, failed, cancelled alert), test connection success/failure/missing credentials, settings page button and webhook URL, public tracking block.
- Full `php artisan test`: **370 passed, 2 skipped (2113 assertions)**, 0 failures (with phase 06's Payment module present).
- `php artisan route:list --except-vendor`: 123 routes, no errors (8 new: `admin.courier.{index,show,refresh,book,retry,manual,test-connection}`, `webhooks.steadfast`). `php artisan schedule:list` shows `*/30 * * * * php artisan courier:sync`.
- Pint ran on `Modules/Courier`. No Vite assets were touched (the small admin JS is inline), so `npm run build` was not needed.

**Open issues / notes**
- Not tested against the real Steadfast API (no credentials; tests must not call it). The response shapes follow the official docs; unknown fields/statuses are stored, not rejected.
- The courier-cancelled alert is shown on the order panel (and as a log warning); there is no `notifications` table, so no database notification is sent.
- Steadfast rejects a duplicate `invoice`. If a booking reached Steadfast but our reply was lost (network error after the request was received), the retry fails with Steadfast's duplicate-invoice message; the admin then enters the consignment manually from the Steadfast panel.
- The admin courier pages and the order panel use the AdminLTE classes; phase 11 may restyle them.

**Next step:** phase 08 includes `courier::admin.partials.order-panel` on the admin order page (pass `$order`) and links `admin.orders.show` (the courier table already links to it when that route exists).

### Phase 08: Admin order management (done)

**Implemented** (all in `Modules/Order`; status changes only through `OrderStateMachine`, fee edits through `OrderService::updateDeliveryFee()`, notes through `OrderService::addNote()`, cash through `PaymentService::recordCollection()`; no logic duplicated)

1. **Routes** (`routes/web.php`, admin group `auth:admin`, every route has a permission middleware):
   - `orders.view`: `GET admin/orders` `admin.orders.index`, `GET admin/orders/{order}` `admin.orders.show`, `GET …/{order}/invoice` `admin.orders.invoice`, `GET …/{order}/packing-slip` `admin.orders.packing-slip`.
   - `orders.export`: `GET admin/orders/export` `admin.orders.export`.
   - `orders.update`: `POST …/{order}/confirm`, `/ship`, `/deliver`, `/delivery-fee`, `/notes` (`admin.orders.{confirm,ship,deliver,delivery-fee,notes.store}`).
   - `orders.cancel`: `POST …/{order}/cancel` `admin.orders.cancel`, `POST …/{order}/return` `admin.orders.return`.
   - `{order}` is numeric only (so `admin/orders/export` is never captured).
2. **Order list** (`Admin\OrderController@index`, view `order::admin.index`): status tabs with counts (All + six statuses; counts follow the other filters), search by order number / name / phone (any phone format: `+880…`, `01…`, partial digits), filters for payment method, payment status and a date range (`<x-daterange>`, `from_date`/`to_date` on `created_at`), all validated by `Requests\Admin\OrderIndexRequest`. Columns: order number (+ item count), customer, mobile (`tel:`), amount, payment method, payment status badge, status badge, date, courier status + tracking code. Row dropdown: View, Confirm (pending only, opens the confirm modal via `?action=confirm`), Print invoice, Packing slip. `withCount('items')`, courier shipments loaded in one query keyed by order id (no relation added to `Order`), 25 per page, `withQueryString()`.
3. **CSV export** (`orders.export`): "Export all filtered" link and bulk checkboxes → "Export selected (N)" (`ids[]`). `response()->streamDownload`, `chunkById(500)`, `text/csv; charset=UTF-8` with a UTF-8 BOM, header row + 17 columns (number, date, name, mobile, address, zone, items, subtotal, discount, delivery fee, grand total, paid, payment method, payment status, status, courier tracking, courier status). Cells starting with `= + - @` are prefixed with `'` (CSV injection guard).
4. **Order detail** (`order::admin.show` + `admin.partials.{timeline,action-modals}`): header (number, status and payment badges, the primary action by status: Confirm / Mark shipped / Mark delivered; secondary Cancel / Return / Edit delivery fee; Invoice and Packing slip links). Left: items (thumbnail, name, SKU, unit price with struck regular price, qty, discount, line total) and totals (subtotal, discount, delivery fee, grand total, paid, outstanding from `PaymentService::outstanding()`), then the timeline (newest first: order placed, status changes, fee changes with old → new fee and total, payment rows, stock restored / restocked, notes, the actor's name: admin name, customer, guest, courier, payment gateway, system). Right: customer card (name, `tel:` phone, address, zone, registered-customer link to `admin.customers.show` when `customers.view`, customer note), payment card (method, paid/outstanding, the order's payments, "Record payment" → phase 06 `payment::admin.partials.collect-modal` when `payments.collect`), the phase 07 courier panel (`courier::admin.partials.order-panel`), internal notes thread with an add-note form.
5. **Status actions** (`Admin\OrderStatusController`, Form Requests in `Requests/Admin`, errors in the `orderAction` bag reopen the modal):
   - Confirm: modal with the fee pre-filled from the snapshot and a live "new grand total" preview (integer paisa JS, display only); the server passes `context.delivery_fee` (+ `fee_reason` = note) to the state machine, which recomputes with `Money` and records old/new fee and total in the history meta.
   - Ship: optional note. Deliver: optional note; for COD with `payments.collect` and an outstanding balance, "Cash collected?" + amount (pre-filled with the outstanding) + date → `recordCollection()` in the **same DB transaction** as the transition, so a rejected amount leaves the order shipped. Without `payments.collect` a collection request is refused before anything changes. Delivered alone never marks the order paid.
   - Cancel: warns "Stock for N items will be restored" (or that it was already restored) and about any paid amount; reason required. Return: "Restock items (N units)" checkbox, explains the financial reversal; reason required; `context.restock`.
   - Edit delivery fee (pending/confirmed only; `DeliveryFeeChangeNotAllowed` → error toastr).
   - Only transitions in `allowedTransitions()` are rendered; `InvalidOrderTransition` from the server → toastr error flash, nothing changed. Forms marked `data-once` disable their submit button after the first submit; the server relies on the state machine's row lock.
6. **Print views** (`order::admin.print.{layout,invoice,packing-slip}`): standalone HTML (no admin chrome), store name/logo/address/phone/email from `SettingService::publicSettings()`, A4 `@page` + `@media print`, Print and Back buttons hidden when printing. Invoice: bill-to, items, totals, paid, amount due, payment status badge, tracking URL as plain text. Packing slip: order number in large type, ship-to box, items with SKU and qty and a "Packed" checkbox column, customer note, **no prices**.
7. **Dashboard data**: `OrderService::countsByStatus()` (`all` + every status, zeros included) and `OrderService::recent(10)` (latest orders with `items_count`).
8. **Notes**: `Admin\OrderNoteController@store` (`StoreOrderNoteRequest`, ≤2000 chars) → `OrderService::addNote()`, redirect to `#order-notes`. Notes never appear on public tracking.
9. **Sidebar**: "Orders" entry (see Shared-file edits).

**Files created**
- `Modules/Order/app/Http/Controllers/Admin/{OrderController,OrderStatusController,OrderNoteController}.php`
- `Modules/Order/app/Http/Requests/Admin/{OrderIndexRequest,ConfirmOrderRequest,ShipOrderRequest,DeliverOrderRequest,CancelOrderRequest,ReturnOrderRequest,UpdateDeliveryFeeRequest,StoreOrderNoteRequest}.php`
- `Modules/Order/app/Services/AdminOrderQuery.php`
- `Modules/Order/resources/views/admin/{index,show}.blade.php`, `admin/partials/{timeline,action-modals}.blade.php`, `admin/print/{layout,invoice,packing-slip}.blade.php`
- Tests: `Modules/Order/tests/Feature/Admin/{AdminOrderManagementTest,AdminOrderExportAndPrintTest}.php`

**Files modified**: `Modules/Order/routes/web.php` (admin group appended), `Modules/Order/app/Services/OrderService.php` (two read methods), `resources/views/layouts/adminsidebar.blade.php` (see Shared-file edits).

**DB changes**: none.

**Test results**
- `php artisan test Modules/Order/tests/Feature/Admin`: **27 passed**. Covers the prompt's list and SPEC P18 #9, 14, 21: `orders.view` sees the list, without it 403 (list and detail), guest → `adminLogin`; action permissions (`orders.update`, `orders.cancel`, `orders.export`); filters (status, phone in two formats and partial, name, order number, date range, payment status), tab counts under filters and filters kept in the links; invalid filter → validation error; courier status/tracking in the list; detail page content and permission-gated actions; confirm with fee 120 (default 80) → fee 120, total 880 → 920, history meta old/new fee and total with the admin as actor, timeline text; invalid fee rejected; fee edit while pending and refused once shipped; pending → delivered POST rejected with an error flash and no change (also return from pending, double confirm); confirm → ship → deliver with cash collected (paid, payment row by the admin); deliver without collection stays unpaid; an over-collection rolls back the delivery; cancel restores stock once (reason required, a second cancel rejected); return with restock restores stock, return without restock does not; notes (trimmed, validation, not on public tracking); `countsByStatus()`/`recent()`; CSV export is `text/csv` with a header row, correct totals, respects filters and `ids[]`, neutralises formulas, needs `orders.export`; invoice and packing slip return 200, packing slip has no prices (`৳`, unit price, "Grand total"), print views need `orders.view`.
- `php artisan test Modules/Order`: 74 passed (562 assertions).
- Full `php artisan test`: **397 passed, 2 skipped (2328 assertions)**, 0 failures.
- `php artisan route:list --except-vendor`: 135 routes, no errors (12 new `admin.orders.*`). `php artisan view:cache` compiled every template (then `view:clear`).
- Pint ran on `Modules/Order`. No Vite assets were touched (small inline admin JS), so `npm run build` was not needed.

**Open issues / notes**
- Not clicked through in a browser (the dev site is not served from this shell and `APP_KEY` is still empty); the flow is covered by the feature tests, the JS (button disabling, live total, modal reopening, bulk-select counter) is untested.
- The list's courier column shows the latest shipment row per order (one provider today).
- The cancel modal's "N items" counts every unit with a product link; units of products that do not track stock are not actually restocked (the state machine/`InventoryService` decide).
- Export of the whole table is unbounded by design (streamed, chunked); the bulk selection is capped at 1000 ids.

**Next step:** phase 09 (Report + Expenses). Phase 11 can use `OrderService::countsByStatus()` / `recent(10)` and restyle `order::admin.*`.

### Phase 09: Report module + Expenses (done)

**Implemented**

1. **Module `Modules/Report`** (`module:make Report`; scaffold `ReportController`, stub views and the Sanctum `apiResource` line removed; `routes/api.php` is an empty placeholder). Provider binds `ReportService`, `ExpenseService` (scoped) and `CsvExporter` (singleton); module `EventServiceProvider` registers `FlushReportCache`.
2. **Migrations** (`2026_12_16_000900_`): `expense_categories` and `expenses` (see Database changes). The categories migration seeds the five defaults through `ExpenseCategorySeeder::seedDefaults()` (idempotent, inserts missing slugs only, never renames). `ReportDatabaseSeeder` calls the same seeder.
3. **Models**: `ExpenseCategory` (`active()`, `ordered()`, `bySlug()`), `Expense` (SoftDeletes, `HasMedia`, collection `attachment` single-file, pdf/jpeg/png/webp, **disk `local` (private)**, `betweenDates()` scope, `money()`). Factories for both.
4. **`ExpenseService`**: create / update (replace or remove the attachment) / soft delete; `createCategory` (unique slug), `updateCategory` (rename, delivery flag, active; slug kept), `deleteCategory` (throws `ExpenseCategoryInUse` when any expense, deleted ones included, uses it; the FK is `restrictOnDelete` anyway). Every write calls `ReportService::flushCache()`.
5. **Expenses admin** `admin/expenses` (`expenses.view|create|edit|delete`): list with category / date range / search filters, a footer with the filtered total and count, pagination, receipt link; create/edit form (title, category (active ones; an existing expense keeps an inactive one), amount with `৳` prefix (commas stripped, ≤2 decimals, > 0), date (not in the future), description, attachment ≤5 MB); delete with confirm. The receipt is served by `GET admin/expenses/{expense}/attachment` (`expenses.view`) because it is stored on the private disk. Categories are managed inline in a modal on the same page: add, rename / flag as delivery expense / deactivate, delete only when unused (disabled button otherwise); validation errors use the `expenseCategory` bag and reopen the modal.
6. **`Support\DateRange`**: inclusive range in the store timezone (`config('app.timezone')`, set from `general.timezone` by the Setting module); presets `today`, `week` (Mon–Sun), `month`, `year`, `custom`; `lastDays(n)`, `month(y, m)`, `between()`; bounds as `Y-m-d H:i:s` strings for bindings; `suggestedGranularity()` (≤31 days day, ≤120 week, ≤731 month, else year). **`Support\DateBucket`**: groups DB per-day rows (portable `DATE()`) into day/week (Monday-keyed)/month/year buckets in PHP and fills empty buckets.
7. **`ReportService`** (all figures are SQL aggregates via the query builder; money summed as `SUM(ROUND(col * 100))` in integer paisa, so SQLite and MySQL agree exactly; dates are bound parameters; only class-defined column names are placed in SQL; results are plain arrays of decimal strings and ints): `summary`, `salesSeries(range, day|week|month|year)`, `byProduct`, `byCategory`, `paymentCollections`, `outstanding(limit = 500)` + `eachOutstanding()` (chunked, for CSV), `deliveryExpense`, `statusReport`, `expensesByCategory`, `dashboard(range = this month)`, `flushCache()`. `ReportService::DEFINITIONS` holds the plain-English definitions used in the popovers and CSV.
8. **Reports UI** `admin/reports` (`reports.view`): tabs Profit & loss, Sales by period, By product, By category, Payment collection, Outstanding, Delivery expense, Order status, Expenses; period presets (Today / This week / This month / This year / Custom with dates) and a group-by selector (summary and sales tabs); stat cards with an info popover ("How this is calculated") quoting the definition; ApexCharts 3.54.1 from jsDelivr (sales vs revenue vs gross profit line, status donut, category revenue/profit bar); a P&L statement table (delivered revenue → returns reversal → product revenue → COGS → gross → delivery income/expense → other expenses by category → net); tables use `money()`; empty states. Sidebar entries "Expenses" and "Reports" (`@can`).
9. **CSV exports** `GET admin/reports/export/{report}` (`reports.export`; report ∈ summary, sales, products, categories, payments, outstanding, delivery, status, expenses) through `CsvExporter::download()`: streamed, UTF-8 BOM, `text/csv; charset=UTF-8`, same period parameters as the page. Text cells starting with `= + - @` (or tab/CR) get a `'` prefix; plain numbers such as `-500.00` stay numeric.
10. **Dashboard API for phase 11**: `ReportService::dashboard(?DateRange)` → `range`, `orders` (total + every status), `cards` (total_sales, collected, outstanding_cod, product_revenue, product_cost, delivery_income, delivery_expense, other_expenses, total_discounts, gross_profit, net_profit), `series` (last 30 days, daily), `top_products` (top 5 by revenue in the range), `generated_at`. Cached 5 minutes under `reports.dashboard.v{version}.{from}_{to}`; `flushCache()` bumps `reports.cache_version` (so every cached range is invalidated at once, on any cache driver). Flushed on `OrderPlaced`, `OrderStatusChanged`, `PaymentRecorded`, `PaymentRefunded` (listener `FlushReportCache`) and on every expense / category write.

**Metric definitions as implemented** (period = `DateRange`, store timezone; soft-deleted orders and expenses are excluded everywhere)
- *Revenue basis*: rows of orders whose `delivered_at` is in the period, **minus** rows of orders whose `returned_at` is in the period **and** that had been delivered (`delivered_at` not null). A delivery and return in the same period net to zero; a return in a later period posts a negative amount in that period. Shipped → returned orders (never delivered) were never revenue, so they reverse nothing and are not counted in `returns_reversal`.
- **Order counts** (`orders`): orders placed (`created_at`) in the period, grouped by their **current** status.
- **Total sales** = Σ `orders.grand_total` placed in the period, status ≠ cancelled (returned orders stay in: it is a booking metric).
- **Product revenue** = Σ `order_items.line_total` on the revenue basis. **Product cost** = Σ `order_items.line_cost` (cost snapshot) on the same basis. **Gross profit** = revenue − cost; `gross_margin_percent` = integer, half-up (`Money::percentageOf`).
- **Delivery income** = Σ `orders.delivery_fee` on the revenue basis. **Total discounts** = Σ `orders.discount_total` on the revenue basis.
- **Delivery expense** = Σ `expenses.amount` dated in the period whose category has `is_delivery_expense = true` (seeded: Courier). **Other operating expenses** = Σ the rest. Shipments store no charges, so courier costs are counted once.
- **Net operating profit** = gross profit + delivery income − delivery expense − other operating expenses.
- **Collected** = Σ `payments.amount` with status `completed` and `paid_at` in the period. A refund flips the payment to `refunded`, so it drops out of collected (also retroactively for its original period); `refunded` = Σ payments marked refunded with `updated_at` in the period (there is no `refunded_at` column).
- **Outstanding COD** (summary) = Σ (`grand_total − paid_amount`) for COD orders whose status is still `delivered`, delivered in the period, with `grand_total > paid_amount`. The **Outstanding** tab / `outstanding()` lists **all** delivered orders not fully paid (any method, not period-limited) with totals for all and for COD.
- **`returns_reversal`**: orders, quantity, revenue, cost, gross_profit, delivery_income, discounts of delivered orders returned in the period, as **negative** amounts; `delivered` holds the gross figures before the reversal.
- **Sales series**: orders/sales by placement day (cancelled excluded); revenue/cost/profit (gross) by delivery day minus return day.
- **By product**: grouped by `order_items.product_id` (name = snapshot `product_name`; items whose product row is gone are grouped by name); **by category**: product → current `category_id` (order items do not snapshot the category); items without a product are "Unknown". Both are sorted by revenue and sum exactly to the summary revenue/cost.
- **Delivery report**: income, expense, net, delivered orders net of returns, average expense and income per delivery (paisa integer division, half-up), delivery categories.

**Files created**
- `Modules/Report/{module.json,composer.json,package.json,vite.config.js,config/config.php}` (scaffold), `routes/{web,api}.php`
- `Modules/Report/app/Providers/{ReportServiceProvider,EventServiceProvider,RouteServiceProvider}.php`
- `Modules/Report/app/Models/{Expense,ExpenseCategory}.php`, `app/Services/{ReportService,ExpenseService,CsvExporter}.php`, `app/Support/{DateRange,DateBucket}.php`, `app/Listeners/FlushReportCache.php`, `app/Exceptions/ExpenseCategoryInUse.php`
- `Modules/Report/app/Http/Controllers/Admin/{ReportController,ExpenseController,ExpenseCategoryController}.php`, `app/Http/Requests/{ReportFilterRequest,ExpenseIndexRequest,ExpenseRequest,ExpenseCategoryRequest}.php`
- `Modules/Report/database/migrations/2026_12_16_00090{0,1}_*.php`, `database/seeders/{ExpenseCategorySeeder,ReportDatabaseSeeder}.php`, `database/factories/{ExpenseFactory,ExpenseCategoryFactory}.php`
- Views: `report::admin.expenses.{index,form}`, `admin.expenses.partials.categories-modal`, `report::admin.reports.index`, `admin.reports.partials.{metric,net-table,series-chart,status-chart,category-chart}`, `admin.reports.tabs.{summary,sales,products,categories,payments,outstanding,delivery,status,expenses}`
- Tests: `Modules/Report/tests/Feature/{ReportServiceTest,ReportAdminTest,ExpenseAdminTest}.php`, `tests/Unit/DateRangeTest.php`, helper `tests/Support/ReportFixture.php`

**Files modified**: `modules_statuses.json` (`"Report": true`), `resources/views/layouts/adminsidebar.blade.php` (see Shared-file edits).

**Test results**
- `php artisan test Modules/Report`: **40 passed (371 assertions)**. The fixture (`ReportFixture`) is built through the real `CheckoutService`, `OrderStateMachine` and `PaymentService` with `Carbon::setTestNow`: three products (600/500/300, 200/200/100, 80/80/50), orders A delivered+collected, B delivered unpaid, C cancelled, D delivered then returned in the same month, E pending, expenses Courier 100 and Marketing 500. Exact asserts for November: revenue **1600.00**, cost **900.00**, gross **700.00** (44%), delivery income **160.00**, delivery expense **100.00**, other **500.00**, net **260.00**, collected **1080.00**, outstanding COD **680.00**, total sales **2580.00** (cancelled excluded), discounts **200.00**, order counts per status, `returns_reversal` −500/−300/−200/−80/−100. Also: an empty period is all zeros; **a return in December of a November delivery** gives December revenue −200.00, cost −100.00, delivery −80.00, net −180.00, a negative day bucket, and nets out over both months; shipped → returned reverses nothing; **changing product cost/selling price and the delivery fee setting afterwards leaves the summary identical**; **by-product and by-category sums equal the summary** revenue/cost/profit, ordering, quantities and margins; deleted product → "Unknown"; series totals equal the summary for day/week/month/year and bucket counts; status report counts/values; payment collections by method/day and a later refund; outstanding list and partial collection; delivery report; deleted and out-of-period expenses ignored; a custom delivery category counts; dashboard cached, flushed by status change, payment and expense save, expires after 5 minutes, defaults to this month. HTTP: every tab renders; summary figures/definitions/chart script/export link; product and outstanding rows; presets in the store timezone; invalid period/tab/granularity rejected; **CSV headers** for all nine exports, BOM, content type, filename, exact values, `-500.00` kept numeric, formula guard; **permissions** (guest → `adminLogin`, no permission 403, `reports.view` without export hides the button and 403 on export, export-only cannot view, unknown report 404, SuperAdmin). Expenses: default categories (Courier is the delivery one, seeder idempotent), create with a PDF on the private disk, receipt route needs `expenses.view`, validation (inactive category, empty title, zero / 3-decimal amount, future date, wrong type, >5 MB), update replaces/removes the attachment, soft delete flushes the cache, filters and the footer total, category add/duplicate/rename/deactivate, in-use (even soft-deleted) category not deletable, unused deleted, permissions per action, sidebar gating.
- Full `php artisan test`: **437 passed, 2 skipped (2705 assertions)**, 0 failures.
- `php artisan route:list --except-vendor`: 147 routes, no errors (12 new: 10 `admin.expenses.*`, 2 `admin.reports.*`).
- The Report queries were also run read-only against the dev MySQL database (no data yet): every method executes under MySQL's `ONLY_FULL_GROUP_BY`.
- Pint ran on `Modules/Report`. No Vite assets touched, so `npm run build` was not needed.

**Open issues / notes**
- Not clicked through in a browser (the dev `APP_KEY` is still empty); the inline JS (popovers, chart rendering, category modal edit mode, custom-range toggle) is untested. ApexCharts loads from jsDelivr like the layout's other CDN assets; without it the page shows "Chart could not be loaded" and all tables still work.
- Category reports use the product's **current** category (order items have no category snapshot); moving a product to another category re-labels its history.
- `collected` drops a payment that is later refunded from its original period too (the refund has no own timestamp column; `refunded` uses `updated_at`).
- Expense attachments are on the private `local` disk (not `public` as the generic media convention says) because receipts are financial documents; they are served only through the admin route.
- Phase 12 may add admin report API endpoints; `routes/api.php` is empty.

**Next step:** phase 10 (Storefront UI). Phase 11 should use `ReportService::dashboard()` for the dashboard cards, the 30-day chart and top products, and restyle `report::admin.*`.

### Phase 10: Storefront UI, "Aurora Bazaar" (done)

**Implemented**
- New module `Modules/Storefront` (thin controllers over `CatalogService`, `PricingService`, `CartService`, `SettingService`, `AddressService`):
  - `/` (`home`, replaces the legacy route for the same URI; the name still resolves), `/shop`, `/category/{slug}`, `/search?q=` (one listing view with chips, sort, price range, a mobile bottom-sheet filter, plain pagination plus "Load more" via `?partial=1` JSON), `/search/suggest` (throttled 30/min/IP, safe fields only: name, url, image, category, price, regular_price, discount_percentage), `/product/{slug}` (gallery with zoom/lightbox, price block with "You save ৳X (Y%)", stock state with the count only when low, quantity stepper, Add to cart, **Buy now** `POST /buy-now` → checkout, description accordion, related products, mobile sticky buy bar, JSON-LD Product + OG meta), `/page/{slug}` (about, privacy, terms, return-policy from the new `pages.*` settings).
  - All routes sit behind `storefront.open`; maintenance renders `storefront::maintenance` (503).
  - Layout `storefront::layouts.shop`: marquee announcement bar, glass sticky header (logo, category mega menu, live search, account, cart badge), footer (store info, social, policy pages), mobile bottom tab bar, cart drawer (focus trap, Esc), toast region. Data from `ShopLayoutComposer` (fail-safe, once per request).
  - Components: `product-card`, `price`, `stock-badge`, `section-heading`, `category-tile`, `quantity-stepper`, `empty-state`, `breadcrumbs`, `icon`, `auth-split`.
  - View composers add empty-cart suggestions to `cart::index` and saved addresses to `order::checkout.create`.
- Re-skinned without logic changes: cart, checkout (three big fields, `inputmode="tel"`, zone segmented control only when location fees are on, payment radio cards for the available methods only, collapsed note, sticky/collapsible summary, "Place order · ৳X", saved-address picker, autofocused first error, hidden idempotency key), success (confetti, copy tracking link, guest sign-up prompt), tracking (animated timeline), auth pages, 404/500.
- Assets (`resources/storefront/**`, Vite): CSS ~13 KB gzipped; `app.js` ~7 KB gz; GSAP + ScrollTrigger + Lenis in a lazy `motion` chunk loaded only on pages with `[data-motion="rich"]` (home); `gallery.js` and `checkout.js` are also lazy chunks. Bootstrap is not loaded on storefront pages.
- This run (resumed after the interrupted one): fixed a Blade compile error in the layout (a multi-line `@json([...])` broke 31 tests; replaced with a `@php` array + `json_encode` with HEX flags), fixed static pages returning 404 (`setting($key, '')` suppressed the schema default), and added the test suite.

**Design notes (motion system and fallbacks)**
- `env.js` computes `reducedMotion` (`prefers-reduced-motion`), `lowPower` (`deviceMemory < 4` or `hardwareConcurrency < 4`) and `finePointer` (`(hover:hover) and (pointer:fine)`).
- `motion.js` (home only, dynamic import, never with reduced motion): Lenis smooth scroll driven by the GSAP ticker, then `parallax.js` (`data-parallax="depth"` layers with `data-depth`, scroll + pointer; lite mode drops pointer parallax and Lenis) and `reveal.js` (split-line headline, clip-path section wipes, staggered cards, pinned horizontal category rail on desktop via ScrollTrigger; a CSS snap carousel on mobile). If the chunk fails or motion is reduced, `initRevealLite()` (IntersectionObserver class toggles) shows everything.
- `tilt.js` (3D tilt + magnetic buttons) runs only on fine pointers without reduced motion or low power.
- `cart.js`: fetch add-to-cart with CSRF, fly-to-cart clone, drawer render from `/cart/summary`, quantity updates, badge count. Without JS every button is a normal form POST or a link to `/cart`, and checkout is a normal form.
- Everything is progressive enhancement: the `no-js` class is swapped to `js` in `<head>`, and hidden-until-revealed styles apply only under `.js`.

**Files created**: `Modules/Storefront/**` (module, controllers, requests, support classes, composers, views, `tests/Feature/StorefrontPagesTest.php`), `resources/storefront/css/{app,tokens,base,components,pages,responsive}.css`, `resources/storefront/js/{app,env,motion,parallax,reveal,tilt,cart,search,gallery,checkout,ui}.js`, `public/images/storefront/{mark,grain}.svg`, `resources/views/errors/{404,500}.blade.php`, `Modules/Setting/app/Http/Requests/UpdatePagesSettingsRequest.php`.
**Files modified**: see the Phase 10 entries in "Shared-file edits log".
**DB changes**: none (the `pages.*` settings use schema defaults until the admin saves them).

**Tests**
- `php artisan test Modules/Storefront/tests`: 19 passed (104 assertions): home empty and seeded, no Bootstrap, shop/category/search, load-more JSON, product with 1000/800 (struck price, −20%, "You save ৳200 (20%)", JSON-LD, OG) and with equal prices (neither), inactive/unknown product 404, buy now, cart empty/filled, checkout (COD shown / hidden when disabled), success + track with a valid token, static pages, 404 page, auth pages on the storefront layout, search-suggest safe fields, maintenance 503, build manifest contains the storefront entries.
- Full suite: 477 passed, 2 skipped, 1 failed: `ProductAdminTest::admin creates a product with images through the form` is intermittent (it passes when run alone and fails on other runs). It uses `Storage::fake('public')`, whose directory under `storage/framework/testing/disks` is shared by concurrent test processes; phase 11's agent was running tests at the same time. It is not related to storefront code.
- `npm run build`: OK. `php artisan route:list --except-vendor`: 160 routes, no errors. Pint run on `Modules/Storefront`.

**Open issues / next steps**
- Manual visual QA at 360/390/768/1024/1440 widths in a real browser was not possible in this agent run (no browser); the CSS is mobile-first with no fixed widths, but phase 13 should check it, plus Lighthouse (LCP/CLS).
- Fonts load from Google Fonts (`display=swap`, preconnect); "Clash Display" is not self-hosted, so the display face falls back to Space Grotesk.
- Media conversions (`thumb`/`card`/`large`) only enter `srcset` once generated; with no queue worker running, the original image is used.

### Phase 11: Admin theme + admin dashboard + customer dashboard (done)

Built in two agent runs (the first was interrupted by a usage limit; the second inspected the partial work, kept it, and finished the rest). Phase 10 ran in parallel; no phase-10-owned file was edited by phase 11.

**What was done**
1. **Admin theme** `public/css/admin-theme.css` (loaded last in `layouts.css`, cache-busted by `filemtime`): Inter, indigo `#4F46E5` + teal `#12B5A6` tokens, dark sidebar with pill active states, compact top bar, 14px cards with soft shadows, `table-sm` with sticky header and zebra hover, 40px form controls, status badge colours per enum value (`.status-pending`, `.status-paid`, …), polished toastr, page-loader bar, empty states, auth card. Mobile: AdminLTE off-canvas sidebar (closes after a link tap) and every `.card table.table` is wrapped in a horizontal scroller by the layout JS.
2. **Layouts** `layouts.{app,meta,css,js,header,sidebar,footer,adminsidebar}`: AdminLTE demo links, demo images and demo meta removed; stacks `custome-css` / `custome-js` kept. Header shows the store logo/name from settings (`AdminLayoutComposer`, computed once per request), page title, pending-orders chip, View store, account menu. Sidebar: the 12 required items, each `@can` + `Route::has()`, active by route name, Orders pending badge, Settings sub-menu per settings group, Users & Permissions (Roles, Permissions, Admins).
3. **Admin users** (Role module): list, create (role, phone normalised), edit (password kept when empty), activate/deactivate; nobody can deactivate themselves and only a SuperAdmin can grant or touch the SuperAdmin role. All behind `roles.manage`.
4. **Admin dashboard** `admin.dashboard` (`dashboard.view`, 403 otherwise): `Modules\Admin\Services\DashboardService` builds everything (the view runs no queries). Period switcher Today / 7 days / This month / This year (unknown values fall back to this month). Order cards (total, pending, confirmed, shipped, delivered, cancelled), Money cards (total sales, collected, outstanding COD, discounts), Profit cards (product cost, delivery income, gross profit, net profit): values from `ReportService::dashboard()` via `money()`, each with a definition tooltip. ApexCharts: 30-day sales vs gross profit area chart, order status donut, top-5 products bar. "Needs attention": pending orders (quick Confirm link opens the order's confirm modal via `?action=confirm`), low/out-of-stock products, failed courier bookings, delivered COD orders unpaid for more than 7 days (with the total due). Recent orders table. Each widget is computed only when the admin has its permission. Fresh install shows friendly empty states.
5. **Components** `resources/views/components/admin/`: `stat-card` (icon, tooltip, negative state, optional link), `status-badge` (enum/string/bool), `empty-state`, `confirm-modal` (one per page, filled from the trigger's `data-confirm-*`), `page-header` (title, subtitle, breadcrumbs, actions slot), `filter-bar`. Applied across the module admin views (see Shared-file edits).
6. **Loading indicators** (`layouts.js`): every form submit disables its submit button and shows a spinner (named submit values still post; opt out with `data-no-loading`; GET/new-tab forms re-enable after 4 s; bfcache restore resets them), top loader bar on navigation, tooltips init, toastr from `session('message')` / `alert-type`.
7. **Customer dashboard** (`user::layouts.account` + `user::account.*`): light "paper" theme with Inter/Space Grotesk and the aurora gradient; left nav on desktop, scrollable top tabs on mobile. Overview (counts, latest order card with status timeline, recent orders, default address, verify/claim prompts), profile, mobile verification, orders (cards with a status timeline), order detail (items, totals, status history, courier provider + tracking code + link), addresses, password.
8. **Admin auth pages**: `auth.admin.login` is a branded centred card with the logo from settings; new shared `auth.admin.layout` used by `forget`, `otp` (6 boxes, paste support, resend timer) and `confirmpass`. The hidden `uuid` fields are gone (the server already ignored them).

**Files created**: `public/css/admin-theme.css`; `resources/views/auth/admin/layout.blade.php`; `resources/views/components/admin/{confirm-modal,page-header}.blade.php`; `Modules/Admin/app/Services/DashboardService.php`, `Modules/Admin/app/View/AdminLayoutComposer.php`, `Modules/Admin/tests/Feature/AdminDashboardTest.php`; `Modules/Role/app/Http/Controllers/AdminUserController.php`, `Modules/Role/app/Http/Requests/AdminUserRequest.php`, `Modules/Role/resources/views/admins/{index,form}.blade.php`, `Modules/Role/tests/Feature/AdminUsersTest.php`; `Modules/User/resources/views/account/partials/{order-card,status-pill,status-timeline}.blade.php`; `Modules/User/tests/Feature/AccountDashboardPagesTest.php`; `tests/Feature/Foundation/AdminLoginPageTest.php`.

**Files modified**: `resources/views/layouts/{app,meta,css,js,header,sidebar,footer,adminsidebar}.blade.php`; `resources/views/admin/dashboard.blade.php`; `app/Http/Controllers/Admin/AdminController.php` (`dashboard()` only); `resources/views/components/admin/{stat-card,status-badge,empty-state,filter-bar}.blade.php`; `resources/views/auth/admin/{login,forget,otp,confirmpass}.blade.php`; `Modules/Admin/app/Providers/AdminServiceProvider.php` (view composer); `Modules/Role/routes/web.php` (admins routes); `Modules/User/resources/views/layouts/account.blade.php`, `Modules/User/resources/views/account/**`; `Modules/User/app/Http/Controllers/Account/OrderController.php` (courier block); markup-only header changes in other modules' admin views (see Shared-file edits).

**DB changes**: none.

**Test results**
- Phase 11 tests: `php artisan test Modules/Admin Modules/Role/tests/Feature/AdminUsersTest.php Modules/User/tests/Feature/AccountDashboardPagesTest.php tests/Feature/Foundation/AdminLoginPageTest.php`: **22 passed (205 assertions)**. Covered: dashboard 200 with `dashboard.view`, 403 without, guest redirect; fresh install empty states and no AdminLTE demo text; card values equal `ReportService::dashboard()` (total sales, collected, gross/net profit, order counts); period switcher ranges and unknown-period fallback; needs-attention lists (pending, low stock, failed booking, COD > 7 days) and their permission gating; sidebar gating (an admin with only `orders.view` sees Orders with its pending badge but not Dashboard, Reports, Products or Roles; a SuperAdmin sees all twelve sections and every settings group); header store name from settings; admin users CRUD/role/toggle/SuperAdmin rules; every account page 200 for the owner; another customer's order detail 404 and not listed; order detail courier link + timeline; cancelled timeline stop; guests sent to login; admin login and the reset screens render branded with no `uuid` field.
- Full `php artisan test`: **478 passed, 2 skipped (3017 assertions)**, 0 failures (run after phase 10 finished).
- `php artisan route:list --except-vendor`: 160 routes, no errors.
- Pint passed on the phase's PHP files. No Vite assets were touched by phase 11 (`admin-theme.css` is a plain public file), so `npm run build` was not needed.

**Open issues / notes**
- **The account area still uses its own standalone layout**, not `storefront::layouts.shop`. When this phase started, the storefront layout did not exist; it was finished by phase 10 in parallel. The account views are built on Bootstrap 5 classes, and loading Bootstrap inside the storefront layout would clash with storefront classes of the same name (`.btn`, `.toast` — Bootstrap hides `.toast` unless `.show`). Phase 13 should unify them: either port the account views to storefront CSS classes and extend `storefront::layouts.shop`, or keep the standalone shell and include the storefront header/tab bar. The account layout already uses the same tokens (paper, ink, aurora, Inter/Space Grotesk).
- Not clicked through in a real browser (no browser in the agent run, and the dev `APP_KEY` is still empty): the ApexCharts rendering, tooltips, off-canvas sidebar and spinner behaviour are untested in a browser. ApexCharts and toastr load from CDNs; without them the dashboard shows "Chart could not be loaded" and every table still works.
- `order::admin.show` keeps its own header block (status badges and the action buttons live there); only its title element was restyled.

**Next step:** phase 12 (REST API v1 + docs), then phase 13 (QA + hardening, including the account/storefront layout unification above).

### Phase 12: REST API v1 + docs (done)

**Implemented** (no business logic in API controllers: they call `CatalogService`, `CartService`, `CheckoutService`, `DeliveryFeeService`, `CustomerService`, `AddressService`, `SettingService`, `PaymentMethodResolver`)

1. **Auth (Passport, guard `api`)**, `Modules\User\Http\Controllers\Api\V1\AuthController`: `POST auth/register` (name, phone, password, optional email; honours `checkout.registration_enabled` → 403; `password_confirmation` checked only when sent; 201 `{user, token, token_type:"Bearer"}`), `POST auth/login` (`login_id`, or the aliases `login`/`phone`/`email`, + password, `throttle:login`; generic 422 for unknown account / wrong password; 403 for disabled; token from `createToken('mobile')`), `POST auth/logout` (revokes the current token), `GET auth/me`. The legacy `v1/user/login`, `v1/user/auth/logout`, `v1/user/full/detail` now route to the same controller (names `api.v1.user.legacy.*` unchanged, documented as deprecated). The old `Api\UserAuthController` is no longer routed (kept on disk: no-delete rule). `register` uses `throttle:login` too.
2. **Catalog**: `GET home` (Storefront module: hero, announcement, categories, featured, latest, best_sellers, discounted), `GET products` (`category_id`, `q`, `sort`, `min_price`, `max_price`, `page`, `per_page` ≤ 50, default 20), `GET products/{id|slug}`, `GET search` (`q` 2-100 required), `GET categories`, `GET categories/{id|slug}/products` (`meta.category`). Resources `ProductResource` / `ProductDetailResource` (decimal-string prices from `PricingService`, int `discount_percentage`, availability, absolute `thumb/card/large` conversion URLs, gallery, `max_quantity`, stock count only when low; no `cost_price`), `CategoryResource`.
3. **Settings / delivery**: `GET settings/public` (`SettingService::publicSettings()` + `payment_methods.available` from the Payment module's resolver + `delivery.zones` + `maintenance`; allow-list, no secrets; reachable in maintenance), `GET delivery/quote` (`items_total`, `zone` → fee, payable, threshold, remaining for free delivery).
4. **Cart**: existing `CartApiController` routes now `storefront.open` + `throttle:api`; `CartResource` adds `cart_token` (keeps `token`); a refused first add deletes the empty guest cart it just created.
5. **Checkout** `POST checkout` (`throttle:checkout`, `storefront.open`): `ApiCheckoutRequest` (extends `PlaceOrderRequest`) takes `Idempotency-Key` header (wins) or body `idempotency_key` (required); cart from `X-Cart-Token` (+ optional bearer, merge); `CheckoutService::place()`; 201 new / 200 repeat key (same order, `"Order already placed."`); 401 when guest checkout is off; body = `OrderResource` (order_number, subtotal, discount, items_total, delivery_fee, total, payment_method/status, status, delivery, items, tracking_token, tracking_url) + `payment.redirect_url` (`shop.payment.start` for online/pending orders, else null).
6. **Tracking** `GET orders/track/{token}` (`throttle:tracking`) reuses `OrderTrackingResource` (masked phone, area, timeline, items, totals, courier block); `GET track/{token}` kept as an alias.
7. **Customer** (`auth:api`, `throttle:api`): `PUT profile`, `PUT profile/password` (`current_password:api`; revokes every token and returns a new one), `GET my-orders` (paginated, `status` filter, `per_page` ≤ 50), `GET my-orders/{id|order_number}` (scoped to the owner + `OrderPolicy` → 404 otherwise), `GET my-orders/{id}/tracking`, `GET/POST addresses`, `PUT/DELETE addresses/{id}` (owner-scoped → 404). Resources `OrderResource`, `OrderItemResource`, `AddressResource`; `UserResource` gains `phone_verified`, `email_verified_at`, `created_at`, absolute `profilePic`.
8. **Rate limiters** in `AppServiceProvider::boot`: `api` (60/min), `login` (10/min IP+identifier), `checkout` (10/min IP), `tracking` (30/min IP).
9. **Docs**: `docs/api/v1.md` (envelope, error table, auth, limits, cart-token flow, idempotency flow, every endpoint with parameters + example request/response, deprecated list, resource privacy table) and `docs/api/hasanshop-v1.postman_collection.json` (v2.1, 35 requests in 7 folders, variables `base_url`, `token`, `cart_token`, `idempotency_key` and ids; test scripts capture `token`, `cart_token`, `cart_item_id`, `tracking_token`, `order_id`, `address_id`; a pre-request script generates the idempotency key).

**Files created**
- `Modules/User/app/Http/Controllers/Api/V1/{AuthController,ProfileController,AddressController}.php`, `app/Http/Requests/Api/{ApiRegisterRequest,ApiLoginRequest,ApiUpdateProfileRequest,ApiChangePasswordRequest,ApiAddressRequest}.php`, `app/Transformers/AddressResource.php`
- `Modules/Product/app/Http/Controllers/Api/V1/ProductController.php`, `app/Http/Requests/Api/{ProductIndexRequest,ProductSearchRequest}.php`, `app/Transformers/{ProductResource,ProductDetailResource}.php`
- `Modules/Category/app/Http/Controllers/Api/V1/CategoryController.php`, `app/Transformers/CategoryResource.php`
- `Modules/Storefront/app/Http/Controllers/Api/V1/HomeController.php`
- `Modules/Setting/app/Http/Controllers/Api/V1/PublicSettingsController.php`, `app/Transformers/PublicSettingsResource.php`
- `Modules/Order/app/Http/Controllers/Api/V1/{CheckoutApiController,DeliveryQuoteApiController,MyOrderController}.php`, `app/Http/Requests/Api/{ApiCheckoutRequest,ApiDeliveryQuoteRequest,MyOrdersRequest}.php`, `app/Transformers/{OrderResource,OrderItemResource}.php`
- Tests: `Modules/Order/tests/Feature/Api/{GuestApiFlowTest,MyOrdersApiTest}.php`, `Modules/User/tests/Feature/Api/{AuthApiTest,AddressApiTest,ApiRouteSecurityTest}.php`, `Modules/Product/tests/Feature/Api/CatalogApiTest.php`, `Modules/Setting/tests/Feature/Api/PublicSettingsApiTest.php`, `Modules/Cart/tests/Feature/Api/CartTokenApiTest.php`
- `docs/api/v1.md`, `docs/api/hasanshop-v1.postman_collection.json`

**Files modified**
- `Modules/{User,Product,Category,Storefront,Setting,Cart,Order}/routes/api.php`, `Modules/User/app/Transformers/UserResource.php`, `Modules/Cart/app/Transformers/CartResource.php`, `Modules/Cart/app/Http/Controllers/Api/V1/CartApiController.php`, `Modules/Order/app/Http/Controllers/Api/V1/OrderTrackingApiController.php`, `app/Providers/AppServiceProvider.php`, `routes/api.php` (see Shared-file edits).

**DB changes**: none (no migrations). Dev MySQL: the Postman run created one test customer (`01999000123`), its tokens and 6 empty guest carts; all were deleted afterwards (dev DB back to 1 user, 0 carts, 0 access tokens). No products exist on dev, so checkout returned 422 there (expected).

**Test results**
- New API tests: 36 (Order 14, User 12, Product 6, Setting 2, Cart 2). Covers P18 #1, 2, 3, 4, 5, 13, 20: full guest flow (home → products → cart → checkout → track, shapes asserted), duplicate Idempotency-Key (header and body) → one order and one stock deduction, missing key / empty cart / validation 422, client prices ignored, COD disabled 422, guest checkout off 401, bearer checkout owns the order, online → `payment.redirect_url`, checkout 429 after 10, generic 404 for unknown tracking token, delivery quote rules; register/login/me/logout with real Passport tokens, login aliases and identical error for unknown/wrong, registration setting 403, inactive 403, legacy aliases, profile + password change (old token revoked, new token works); address CRUD and another customer's address 404; my-orders only own (pagination, status filter, per_page limit), another customer's / guest order 404, unauthenticated 401 JSON (no redirect), order payload has no cost/admin note/IP/idempotency key; products have no `cost_price`, int discount %, absolute webp conversion URLs, filters/sorts/validation, inactive 404, categories, search min 2, catalog 429; public settings contain no secrets and stay up in maintenance while products return 503; `cart_token` flow; **no `api/*` route uses `auth:admin`, `permission:`, `role:` or Sanctum**, every `api/v1` route is named `api.v1.*`, every API route is throttled and `auth` is only `auth:api`.
- Full `php artisan test`: **514 passed, 2 skipped (4019 assertions)**, 0 failures.
- `php artisan route:list --except-vendor`: 179 routes, no errors (31 under `api/`).
- Postman CLI (`postman collection run`) against `php artisan serve` on the dev DB: 35 requests, 52 assertions, 0 failures.
- Pint ran on all touched files. No assets touched (no `npm run build`).

**Open issues / not done**
- Optional OTP endpoints (`auth/otp/send|verify`, `auth/password/forgot|reset`) were **not** added: `PhoneVerificationService` and the password-reset flow keep their pending state in the web session, which the stateless API does not have. Adding them needs a token-based pending state in the User module services (a later phase). Documented in `docs/api/v1.md` §11.
- The online payment flow for the app is a WebView to `shop.payment.start`; there is no native SDK flow.
- Dev has no catalog data, so the live Postman run could not place an order; the full order flow is covered by feature tests.

**Next step:** phase 13 (QA + hardening).

### Phase 13: QA, hardening and final acceptance (done)

**What was done**
1. **Required-test audit (SPEC P18):** each of the 22 required tests is mapped to concrete test methods below. #22 only checked the old order before, so it gained a full test, and new tests were added in `tests/Feature/Acceptance/`:
   - `OwnerJourneyTest`: the owner's six goals end to end over real HTTP, with Steadfast faked.
   - `SettingsAffectNewOrdersOnlyTest`
   - `AdminRouteSecurityTest`
   - `ProductionErrorsTest`
   - `HardeningTest`
2. **Full run:**
   - `composer dump-autoload` and `optimize:clear` ran.
   - `php artisan test`: **530 passed, 2 skipped, 0 failed (4292 assertions)**. The skips are conditional guards for "module not installed" paths.
   - `route:list --except-vendor`: 179 routes, no errors, 0 duplicate method+URI pairs.
   - `npm install && npm run build`: OK. Sass deprecation warnings come from the legacy Bootstrap `resources/sass/app.scss` entry. `npm audit` reports advisories in dev dependencies; they were not changed.
   - Pint: clean on `app`, `Modules`, `routes`, `tests` and `bootstrap/app.php`.
   - `migrate:fresh --seed` on a throwaway `database/qa.sqlite`, after first checking that the connection really was SQLite: 37 migrations, 30 permissions, the default admin, 50 settings and 5 expense categories. The file was then deleted. The dev MySQL DB was never touched.
3. **Security review:**
   - **Debug output:** no `dd(`/`dump(`/`var_dump`.
   - **Hardcoded secrets:** none.
   - **Raw Blade output:** every `{!! !!}` is either `json_encode` with the HEX flags or `nl2br(e(...))`. The two scaffold `{!! config() !!}` stubs were deleted.
   - **Raw SQL:** raw expressions use only constant column names or `?` bindings. The `{$column}` in `ReportService` comes from a hardcoded list.
   - **Mass assignment:** no `$guarded = []`. The legacy geo lookup models have no `$fillable`, so they keep Laravel's default `$guarded = ['*']`.
   - **Form Request authorization:**
     - Admin requests delegate to route `permission:` middleware, which `AdminRouteSecurityTest` now enforces for **every** `admin/*` route.
     - Customer requests check `$this->user()`.
   - **Uploads:** all MIME-validated (`image` + `mimes`, and `mimetypes` for expense attachments). Product images are limited to 4 MB. **New:** an SVG logo is rejected when it contains script, event handlers, `javascript:` or entities.
   - **Secrets:** encrypted at rest and never rendered back. Covered by the existing Setting tests.
   - **`APP_DEBUG=false`:** a crash shows the generic error page and the generic API JSON. `ProductionErrorsTest` proves no message, SQL, class or path leaks, and that `debug` is added only in the `local` environment.
   - **CSRF:** only the gateway callbacks/IPN (`payment/sslcommerz/*`, `webhooks/sslcommerz/ipn`) and `webhooks/steadfast` are outside the `web` group. Each is throttled and verified server-side (validation API / bearer token).
   - **Throttles:**
     - login: web, admin and API
     - OTP: all of its routes
     - checkout: web and API
     - tracking: web, lookup and API
     - search-suggest, cart and catalog API
     - **new:** web registration (`throttle:login`)
   - **Session regeneration:** both customer and admin sign-in regenerate the session (tested).
4. **Performance:**
   - `Model::preventLazyLoading(! isProduction())` is on. The whole suite runs with it and showed no lazy-loading violations.
   - Indexes exist on the filter columns:
     - orders: status, payment_status, payment_method, customer_phone, delivered_at, (status, created_at)
     - products: is_active, is_featured, sold_count, (is_active, created_at)
     - categories: is_active, sort_order
     - payments: status, paid_at, method
     - shipments: status, courier_status, booked_at
     - expenses: expense_date, (category, date)
   - Settings (`settings.all`), home sections and the dashboard are cached and busted on writes (existing tests).
5. **Cleanup:** the files listed under "Shared-file edits" (Phase 13) were deleted: demo assets, laravel/ui password views, the old frontend template, scaffold stubs, and the shadowed legacy `/` route. The legacy sidebar had already been cleaned in phase 11. `README.md` is now a real setup guide (requirements, install, `.env` keys, migrate/seed, `passport:keys`, `storage:link`, queue worker, scheduler via cron or Windows Task Scheduler, default admin, where the Steadfast/SSLCommerz credentials go, webhook and callback URLs, go-live checklist).
6. **Owner guide:** `docs/OWNER-GUIDE.md` covers adding a product, processing an order (confirm with fee → Steadfast → ship → deliver → record cash), cancels and returns, expenses, the profit report (plain-language definitions plus a worked ৳570 example), and settings.
7. **Admin UX fix:** an admin without `dashboard.view` now lands on their first allowed section after login instead of getting a 403.

**Files created:** `tests/Feature/Acceptance/{AdminRouteSecurityTest,OwnerJourneyTest,SettingsAffectNewOrdersOnlyTest,ProductionErrorsTest,HardeningTest}.php`, `docs/OWNER-GUIDE.md`.
**Files modified / deleted:** see "Shared-file edits log" (Phase 13 entries) and `README.md`.
**DB changes:** none. No migrations. The dev MySQL DB was not touched.

**SPEC P18 required tests → evidence**

| # | Requirement | Test(s) |
|---|---|---|
| 1 | Guest can browse products | `StorefrontPagesTest::test_shop_category_and_search_listings_render`, `::test_product_page_shows_struck_regular_price_and_discount_badge`; `GuestApiFlowTest::test_guest_can_browse_add_to_cart_check_out_and_track`; `OwnerJourneyTest` |
| 2 | Guest can add to cart | `CartWebTest::test_guest_adds_a_product_and_gets_the_json_summary`; `CartApiTest::test_guest_adds_to_cart_and_receives_a_token` |
| 3 | Guest checkout without registering | `CheckoutTest::test_guest_checks_out_with_name_phone_and_address_only`; `GuestApiFlowTest::test_guest_can_browse_add_to_cart_check_out_and_track`; `OwnerJourneyTest` |
| 4 | Customer can register and log in | `CustomerAuthTest::test_customer_can_register_with_mobile_and_password_only`, `::test_customer_can_log_in_with_mobile_in_any_format`; `AuthApiTest::test_register_then_login_me_and_logout` |
| 5 | Customer sees only own orders | `AccountOrdersTest::test_customer_sees_own_orders_with_items_and_others_get_404`; `AccountDashboardPagesTest::test_another_customers_order_detail_is_not_reachable`; `MyOrdersApiTest::test_my_orders_lists_only_the_customers_orders_with_pagination`, `::test_order_detail_and_tracking_are_owner_only` |
| 6 | Disabled COD rejected | `CheckoutTest::test_disabled_cod_returns_422`; `GuestApiFlowTest::test_disabled_cod_and_guest_checkout_are_rejected`; `PaymentGatewayManagerTest::test_available_hides_cod_when_it_is_disabled` |
| 7 | Disabled online payment rejected | `CheckoutTest::test_disabled_or_unconfigured_online_payment_returns_422`; `PaymentGatewayManagerTest::test_checkout_with_an_unavailable_method_returns_422`, `::test_available_hides_online_when_disabled_or_not_configured` |
| 8 | Delivery fee calculated correctly | `DeliveryFeeAndNumberingTest::test_default_fee`, `::test_zone_fees_when_location_based`, `::test_free_threshold_wins_over_every_other_rule`; `GuestApiFlowTest::test_delivery_quote_follows_the_settings_rules` |
| 9 | Admin can override delivery fee | `OrderStateMachineTest::test_confirm_with_fee_override_recalculates_grand_total_and_writes_history`; `AdminOrderManagementTest::test_confirm_with_fee_120_updates_total_and_writes_history_with_old_and_new_fee`; `OwnerJourneyTest` |
| 10 | Historical prices unchanged after product update | `CheckoutTest::test_product_price_edit_after_the_order_leaves_order_items_unchanged`; `ReportServiceTest::test_changing_product_cost_and_price_after_the_fact_does_not_change_the_report`; `SettingsAffectNewOrdersOnlyTest` |
| 11 | Discount math correct | `PricingServiceTest::test_1000_800_gives_200_and_20_percent`, `::test_equal_prices_have_no_discount`, `::test_rounding_999_333`, `::test_paisa_amounts_are_exact`; `ProductAdminTest::test_selling_price_above_regular_is_rejected` |
| 12 | Stock never negative | `CheckoutTest::test_two_sequential_checkouts_for_the_last_unit_second_fails_and_stock_never_goes_negative`; `InventoryServiceTest::test_deduct_beyond_stock_throws_and_leaves_stock_unchanged`; `InventoryAdminTest::test_admin_adjust_cannot_take_stock_negative` |
| 13 | Duplicate checkout creates one order | `CheckoutTest::test_duplicate_idempotency_key_returns_the_same_order_and_deducts_stock_once`; `GuestApiFlowTest::test_idempotency_key_in_the_body_works_and_a_duplicate_returns_the_same_order`; `OwnerJourneyTest` (double submit) |
| 14 | Invalid transitions rejected | `OrderStateMachineTest::test_invalid_transition_pending_to_delivered_throws_and_changes_nothing`, `::test_allowed_transitions_follow_the_rules`; `AdminOrderManagementTest::test_invalid_transition_from_the_ui_is_rejected_with_an_error_flash_and_no_change` |
| 15 | Cancel restores stock exactly once | `OrderStateMachineTest::test_cancel_restores_stock_exactly_once`, `::test_return_restocks_only_when_asked_and_only_once`; `AdminOrderManagementTest::test_cancel_restores_stock_and_requires_a_reason` |
| 16 | Return reverses finance figures | `ReportServiceTest::test_a_return_in_a_later_month_posts_a_negative_reversal_in_that_month`, `::test_summary_figures_are_exact`, `::test_shipped_then_returned_order_has_nothing_to_reverse` |
| 17 | Courier booking never duplicated | `ShipmentBookingTest::test_booking_twice_makes_one_api_call_and_one_shipment`, `::test_a_booking_in_progress_is_rejected_with_409`; `OwnerJourneyTest` |
| 18 | Payment verification server-side | `SslCommerzPaymentTest::test_success_callback_with_an_invalid_validation_is_not_paid`, `::test_a_forged_success_post_without_val_id_is_rejected`, `::test_valid_response_with_the_wrong_amount_is_not_paid`, `::test_ipn_verifies_server_side_and_marks_paid`, `::test_valid_response_with_the_correct_amount_is_paid_exactly_once` |
| 19 | Profit calculations correct | `ReportServiceTest::test_summary_figures_are_exact`, `::test_by_product_and_by_category_sum_to_the_summary_revenue`; `OwnerJourneyTest` (net ৳570 through HTTP, dashboard and report pages) |
| 20 | Public API exposes no private data | `CatalogApiTest::test_products_list_is_paginated_filtered_and_has_no_private_fields`; `MyOrdersApiTest::test_order_payload_has_no_private_or_internal_fields`; `TrackingTest::test_api_tracking_resource_has_no_full_phone_or_address`; `PublicSettingsApiTest::test_public_settings_expose_store_info_and_never_secrets`; `StorefrontPagesTest::test_search_suggest_returns_only_safe_fields` |
| 21 | Unauthorized users cannot run admin operations | `AdminRouteSecurityTest` (all five tests: every `admin/*` route has `auth:admin` + a known `permission:…,admin`; a no-permission admin gets 403/404 on every route; guests and customers are redirected to the admin login); `AdminOrderManagementTest::test_status_actions_need_their_permissions`; `RolePermissionTest::test_admin_without_permission_gets_403_on_role_routes`; `ApiRouteSecurityTest::test_no_admin_routes_are_under_api` |
| 22 | Settings changes affect new orders only | `SettingsAffectNewOrdersOnlyTest::test_new_settings_and_prices_apply_to_new_orders_and_never_to_existing_ones`; `CheckoutTest::test_changed_delivery_settings_leave_the_existing_order_fee_unchanged` |

**Owner acceptance criteria (SPEC header) → evidence**

| Criterion | Status | Evidence |
|---|---|---|
| Add a product in seconds | ✅ | `OwnerJourneyTest` (simple form: name, category, prices, cost, stock); `ProductAdminTest::test_admin_creates_a_product_with_images_through_the_form` |
| See orders | ✅ | `OwnerJourneyTest`; `AdminOrderManagementTest::test_admin_with_orders_view_sees_the_list`, `::test_filters_by_status_phone_search_and_date` |
| Confirm an order and adjust its delivery fee | ✅ | `OwnerJourneyTest` (80 → 120, history meta old/new); `AdminOrderManagementTest::test_confirm_with_fee_120_updates_total_and_writes_history_with_old_and_new_fee` |
| Send it to Steadfast | ✅ (faked API) | `OwnerJourneyTest`; `ShipmentBookingTest::*` (Steadfast faked with `Http::fake`; live keys needed for a real booking) |
| Mark it shipped or delivered | ✅ | `OwnerJourneyTest` (ship on booking, delivered via webhook); `AdminOrderManagementTest::test_full_flow_confirm_ship_deliver_with_cash_collected`; `SteadfastWebhookTest::test_delivered_moves_a_shipped_order_to_delivered_and_writes_history` |
| See exactly how much money was earned, and the actual profit | ✅ | `OwnerJourneyTest` (collected ৳1,720, net profit ৳570 on the dashboard and reports page); `ReportServiceTest::test_summary_figures_are_exact` |
| Every test passes and the build passes | ✅ | 530 passed / 0 failed; `npm run build` OK; route:list clean |

**Not achievable without credentials (code paths tested with fakes only)**
- **Steadfast:** a real booking, the status API, the balance check and the webhook from Steadfast's servers. They need the API key, secret key and a webhook token entered in Settings → Courier, and the webhook URL set in the Steadfast panel.
- **SSLCommerz:** real sandbox or live sessions, the validation API and the IPN. They need the store ID and password in Settings → Payment.
- **SMS** (OTP, order SMS): needs `SMS_API_KEY` / `SMS_SENDER_ID` in `.env`. Until then messages are logged and reported as `not_configured`.
- **Google sign-in:** needs `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET`.

**Known limitations**
- **The dev `.env` still has an empty `APP_KEY`.** The owner must run `php artisan key:generate`; agents may not edit `.env` secrets. Until then the dev site cannot encrypt sessions or settings.
- **No real-browser visual QA was possible in the agent run** (no browser available). Not checked by hand:
  - the responsive breakpoints at 360–1440 px
  - GSAP/Lenis motion
  - ApexCharts
  - the off-canvas admin sidebar
  - Lighthouse LCP/CLS

  The server-rendered output is covered by tests.
- ~~**The customer account area keeps its own standalone layout**~~ Resolved by the "Parallax upgrade" (2026-12-19): `user::layouts.account` now extends `storefront::layouts.shop` (same header, footer, tab bar, cart drawer), and every account view uses storefront CSS classes and `<x-storefront::icon>`. No Bootstrap or bootstrap-icons CDN is loaded on customer pages (asserted by `AccountStorefrontShellTest`).
- **API gaps:**
  - The API has no OTP/password-reset endpoints, because the pending state lives in the web session (phase 12 note).
  - The online payment flow in the app is a WebView.
- "Clash Display" is not self-hosted; the display font falls back to Space Grotesk.
- Media conversions (webp `thumb`/`card`/`large`) need a running queue worker; without one the original image is served.
- SVG logos are checked with a pattern filter, not a full sanitiser. Only admins with `settings.edit` can upload them.
- `npm audit` lists advisories in dev/build dependencies (not shipped to browsers). They were left alone because the dependency rules forbid unplanned upgrades.

**Next steps (for the owner / a future phase)**
1. `php artisan key:generate`, `php artisan passport:keys`, `php artisan storage:link` on the real server. Change the `admin@hasanshop.test` password. Assign `SuperAdmin` to `admin@gmail.com` if it is the owner.
2. Enter the Steadfast and SSLCommerz credentials and press **Test connection**. Place one sandbox online order and one COD order booked to Steadfast.
3. Set up the queue worker and the every-minute scheduler (README §4).
4. Do a browser QA pass on mobile and desktop and run Lighthouse. Then optionally unify the account layout with the storefront shell and self-host the display font.
5. Optional API additions: token-based OTP/password reset for the app, then bKash/Nagad drivers behind `Contracts\PaymentGateway`.

## Showcase seeder (2026-12-19)

**Done:** a real-photo demo catalog the owner can seed explicitly: 2 categories ("Smart Gadgets", "Urban Fashion", sort 1/2, active, each with a category image) and 5 products each (SKUs `SG-001…005`, `UF-001…005`) with a short description, a 4-paragraph plain-text description (rendered with `nl2br(e())`), BDT regular/selling/cost prices (7 discounted, 3 full price), stock 4–60 (SG-004 at 4 = low stock), `track_stock`, active, 3 featured, 1 main + 2 gallery images. Created through `CategoryService::create()` / `ProductService::create()` (so the `initial` stock movements and media conversions are the normal ones). Idempotent by slug; reads only local files. Not called by `DatabaseSeeder` or `ProductDatabaseSeeder` (the old `CatalogSeeder` is untouched).

**Files (new):**
- `Modules/Product/database/seeders/ShowcaseCatalogSeeder.php`
- `Modules/Product/database/seeders/images/{smart-gadgets,urban-fashion}/*.jpg` (32 JPEGs, ≤1600 px long side, ≤400 KB, width ≥1000) and `images/CREDITS.md` (photographer, source page, photo ID; all Unsplash License)
- `Modules/Product/tests/Feature/ShowcaseCatalogSeederTest.php` (2 tests)

**Run it:**
```
php artisan db:seed --class="Modules\Product\Database\Seeders\ShowcaseCatalogSeeder"
php artisan queue:work --stop-when-empty      # generates the thumb/card/large webp conversions
```

**Dev MySQL:** `storage:link` created `public/storage`. `db:seed` (base seeders) ran. The showcase seeder ran with `MEDIA_DISK=public MEDIA_QUEUE=media` as process env overrides (see the issue below), then `queue:work --queue=media --stop-when-empty` processed the 32 conversion jobs. Result: 2 categories, 10 products, 32 media rows (disk `public`), 10 `initial` movements, 92 webp conversion files under `storage/app/public`. A second run created nothing.

**Tests:** full suite `532 passed, 2 skipped` (was 530).

**Open issues found:**
- **`.env` has `MEDIA_DISK = "s3"`** but the S3 Flysystem adapter is not installed, so **every image upload on the dev site (admin product/category/logo) fails** with `Class "League\Flysystem\AwsS3V3\PortableVisibilityConverter" not found`. The project disk is `public`: the owner should switch to the commented `MEDIA_DISK = "public"` line. The seeder now checks the disk first and stops with a clear message instead of leaving half a catalog. (A first attempt left 1 category + 1 product + 2 `s3` media rows; they were removed by hand, and the whole application cache was flushed once.)
- **72 stale `App\Mail\ForgetPassMail` jobs from January 2025** sit on the `default` queue. They were deliberately **not** processed (they would email old password-reset messages). The owner should clear them (`php artisan queue:clear`) before starting a worker on `default`.
- `APP_URL=http://localhost`; media URLs are built from it, so set it to the real dev host (e.g. `http://hasanshop.test`) for images to load in the browser.

## Parallax upgrade: storefront motion layer + account area rebuild (2026-12-19)

The owner asked for a unique parallax web view on the customer side (mobile and desktop), on the account area as well as every shop page. Ran in parallel with the showcase-seeder agent; nothing under `Modules/Product/database/**` was touched and no `migrate`/`db:seed` was run.

**Motion architecture**
- `resources/storefront/js/app.js` now loads `motion.js` (dynamic import, its own chunk) on **every** storefront page, never with `prefers-reduced-motion`. On checkout it waits for `requestIdleCallback` so it never competes with typing. `initRevealLite()` still runs for `[data-reveal]`.
- `motion.js` starts Lenis (not in lite mode, not on checkout; nested scrollers such as the drawer, sheet, search panel, dialogs and `[data-lenis-prevent]` keep native wheel; `sf:scroll-lock`/`sf:scroll-unlock` events from the cart drawer and filter sheet stop/start it), then runs the shared layer and dispatches a per-page module by `<body data-page>`: `js/pages/{home,shop,product,cart,checkout,success,track,account}.js` (bundled into the motion chunk, receive `{ gsap, ScrollTrigger, lenis, lite, fine, countUp, tweenMoney }`, so they never import GSAP themselves).
- Shared (`reveal.js`, `fx.js`): split-line headlines (`[data-split]`), `[data-enter]` intros (`""` fade-up, `children` stagger, `pop`, `flip`), clip-path wipes (`[data-wipe]`), card cascades via `ScrollTrigger.batch` on `[data-stagger] > *` (only cards below the fold start hidden, so no flicker and no delayed LCP; "Load more" appends cascade in on `sf:content`), parallax backdrops (`[data-backdrop]` layers by `data-depth`, scroll + pointer), count-ups (`[data-count]`, always end on the server-rendered text), a thin aurora scroll-progress bar, and a cursor-follow aurora glow (desktop fine pointers, not lite, not checkout). Magnetic buttons and 3D tilt stay in `tilt.js` (fine pointers only, never reduced/lite).
- **Flicker gate:** the `<head>` script adds `motion-pending` (unless reduced motion). CSS hides only `[data-split]`, `[data-enter]`, the home hero copy and the product savings pills under it, with a CSS failsafe that shows them after 1.8 s if the chunk never arrives. `motion.js` applies every from-state first, then removes the class.
- **Page enter:** `main` fades in with CSS (opacity only: a transform on `main` would re-anchor the fixed buy bar and filter sheet), plus cross-document View Transitions (`@view-transition`, reduced-motion guarded).
- **Fallbacks:** no JS → everything visible and every form/link works (no element depends on JS to appear). Reduced motion → the chunk is never loaded, CSS animations are cut by the existing global rule, orbs/tilt/buy-bar transitions off. Low power (`env.js lowPower`) → lite: no Lenis, no pointer parallax, no glow, aurora blobs frozen, lighter staggers. Coarse pointers → no tilt, magnetic, drag-rail mouse dragging, glow or pointer parallax.

**Per page**
- **Home:** unchanged behaviour (hero depth parallax, hero intro, pinned category rail on desktop, velocity marquee), now as `pages/home.js`. The hero cut-outs no longer animate from opacity 0 (one of them is usually the LCP image).
- **Shop / category / search:** parallax banner `<x-storefront::backdrop>` (aurora + the category image at depth when it has one, floating orbs), a tilting category art card on desktop, title split-line reveal, the filter bar compacts once the banner scrolls away and follows the header when it hides, card cascade including load-more appends. Fixed an existing mobile bug: the filter bar's `backdrop-filter` trapped the fixed bottom sheet inside it (the glass now lives on `::before`).
- **Product:** gallery halo at its own depth, scroll-linked image zoom, pointer parallax of image vs. ribbon/hint chips, split title, price counts down from the regular price (up from 0 when not discounted), "You save" and −X% pills pop, related products are a drag-to-scroll (mouse) / scroll-snap (touch) rail that slides in, the mobile buy bar tucks away while the real buy form is on screen (IntersectionObserver in `ui.js`, works without the chunk). Sticky info column (CSS) kept.
- **Cart:** aurora header, lines stagger in, totals count up, removing a line collapses it (clip-path + slide) before the normal form POST, the empty state floats.
- **Checkout (calm):** soft aurora behind the heading, CSS-only rises for the field groups, native scrolling, no cursor effects; when the delivery zone changes, `checkout.js` writes the final text first and the fee/totals count to it (`sf:quote`), and the summary glows once.
- **Success:** dark parallax backdrop, split headline, the order number is a ticket that flips in, check-mark halo pulse (confetti unchanged).
- **Track:** aurora header; the timeline line draws with scroll and each step pops when the line reaches it (draws over time if the page is too short to scroll); the progress steps rise in sequence.
- **Account (rebuilt, B3):** `user::layouts.account` extends `storefront::layouts.shop` (`data-page="account"`). Dark parallax hero with an aurora-ring avatar (initials) and greeting; desktop sticky left rail, mobile sticky horizontal pill tabs (≥44 px) with an aurora indicator that glides from the previously active tab (sessionStorage). Overview: animated counters (orders, in progress, delivered, total spent on delivered orders), latest order card with the animated status timeline, quick actions, recent orders, default address, mobile-verification tile. Orders: cards with status pills, staggered. Order detail: status + payment pills, total count-up, items, totals, delivery, courier tracking (aurora button), drawn history timeline. Addresses: tilt cards + storefront form (label chips). Profile, password, phone verification: storefront fields with inline errors. Flash messages render inline (`inline_flash` section skips the storefront toast). Forms use a new `[data-submit-lock]` (spinner, one submit).
- **Mobile (B4):** checked by reading the CSS at 360/390/768/1024/1440: no fixed widths, the nav strip bleeds exactly to the gutters, the gallery halo stays inside the column, `body { overflow-x: clip }`, tap targets ≥44 px in the account area, safe-area insets come from the existing tab bar/buy bar rules.

**Files created:** `resources/storefront/js/fx.js`, `resources/storefront/js/pages/{home,shop,product,cart,checkout,success,track,account}.js`, `resources/storefront/css/{motion,account}.css`, `Modules/Storefront/resources/views/components/backdrop.blade.php`, `Modules/Storefront/tests/Feature/ParallaxUpgradeTest.php`, `Modules/User/tests/Feature/AccountStorefrontShellTest.php`.
**Files modified:** `resources/storefront/js/{app,motion,reveal,ui,cart,checkout}.js`, `resources/storefront/css/{app,components}.css`; `Modules/Storefront/resources/views/{layouts/shop,partials/head,components/icon,components/price,shop/index,product/show}.blade.php`; `Modules/Cart/resources/views/index.blade.php`; `Modules/Order/resources/views/{checkout/create,checkout/success,track/show,track/lookup}.blade.php`; `Modules/User/resources/views/layouts/account.blade.php` and all of `Modules/User/resources/views/account/**` (child views now fill `@section('account')`, because `content` belongs to the storefront layout); `Modules/User/app/Http/Controllers/Account/DashboardController.php` (adds `stats`: one grouped status count + delivered totals summed with `Money`). Field names, routes, CSRF and idempotency fields are unchanged.
**DB changes:** none.

**Verification**
- `npm run build`: OK. Storefront CSS `app-*.css` 79.9 KB, **17.97 KB gzipped** (budget 60 KB). Storefront entry `app-*.js` 22.5 KB / 7.96 KB gz. **GSAP + ScrollTrigger + Lenis + page modules are only in the lazy `motion-*.js` chunk** (154 KB / 56.7 KB gz), listed under the entry's `dynamicImports`; `gallery` and `checkout` chunks unchanged. (The 225 KB CSS / 117 KB JS files are the legacy Bootstrap `resources/sass` + `resources/js` entries, not storefront.)
- `php artisan view:cache` then `view:clear`: OK. `route:list --except-vendor`: 179 routes.
- `php artisan test`: **540 passed, 2 skipped (4541 assertions)**, 0 failures (includes the 8 new tests here and the showcase seeder's tests).
- Pint on the changed PHP files.

**Not done / limits**
- No real-browser run was possible in this agent session (no browser): the motion itself, Lighthouse LCP/CLS and the breakpoints were reviewed in code only. A manual pass on a phone and a desktop is still recommended.
- The motion chunk is 56.7 KB gzipped (GSAP + ScrollTrigger + Lenis); it loads after first paint and is cached across pages.
- View Transitions apply only in browsers that support cross-document transitions (Chromium); others just navigate normally.

## S3 media storage fix (2026-12-19)
- **Root cause:** `aws/aws-sdk-php` was in `composer.json`/`composer.lock` but was never installed in `vendor/`, so the S3 driver failed with `Class "Aws\S3\S3Client" not found`.
- **Fix:**
  - `composer.json` constraints relaxed from exact pins to `^3.415` (SDK) and `^3.25` (flysystem adapter); the lock is in sync, and `composer install` installed aws-sdk-php 3.415.0.
  - `.env` `MEDIA_*`/`AWS_*` lines normalised to `KEY=value` (values unchanged); `.env.example` now lists `AWS_ENDPOINT`, `AWS_URL` and `MEDIA_DISK`.
  - `config/filesystems.php`: the `s3` disk now sets `'visibility' => 'public'`.
- **New:** `app/Console/Commands/MoveMediaDisk.php` (`php artisan media:move-disk {from} {to} [--dry-run] [--delete-source]`), tested by `tests/Feature/Foundation/MoveMediaDiskTest.php` (3 tests).
- **Data:** the 32 showcase media items (originals plus conversions) were moved from `public` to `s3`, and all 124 URLs return 200 from Contabo. The local copies in `storage/app/public/{id}` were kept; delete them after a backup check.
- **Checks:**
  - A real upload through `ProductService` stored the image on S3 (HTTP 200).
  - `forceDelete` removed the file from the bucket.
  - Re-running the seeder is a no-op.
- **Tests:** unaffected. They keep `MEDIA_DISK=public` from `phpunit.xml`, so they never touch the bucket.

## Bangla i18n: foundation (2026-12-19)
The owner asked for the whole site in Bangla and English, switchable at any time. This step builds the infrastructure. The translation agents then translate the module views; the conventions and ownership rules are in **[docs/ai/I18N.md](I18N.md)**.

**What was built**
- **Locales:** `config/app.php` gains `supported_locales` (`en` => English, `bn` => বাংলা). `locale` and `fallback_locale` stay `en`.
- **`App\Support\Localization`:** resolves, applies and persists the locale.
  - Web priority: `?lang=` > session > signed-in user/admin `locale` > cookie > `general.default_locale` > config.
  - API: `Accept-Language` (bn* => bn, otherwise en), else the default setting.
  - `apply()` sets the App locale, Carbon/Date and the shared `$currentLocale`.
- **Middleware:** `App\Http\Middleware\SetLocale` is appended to the web group and `SetApiLocale` to the api group (it adds `Content-Language`), both in `bootstrap/app.php`.
- **Route:** `GET /locale/{en|bn}` (`locale.switch`, `throttle:30,1`), handled by `App\Http\Controllers\LocaleController`. It stores the session value, a one-year cookie, and the user and admin `locale` columns, then redirects to the same-host referrer only (with `?lang=` stripped), else `home`.
- **Setting:** `general.default_locale` (en|bn, default en).
  - Added to `SettingSchema` (General form select), `UpdateGeneralSettingsRequest` (`sometimes|required|in:en,bn`) and `SettingService::publicSettings()['locale']` (`default`, `current`, `supported`).
  - The SettingsSeeder was run on dev, which added the row.
- **Helpers** (`app/Helper/helpers.php`):
  - `bn_digits()`, `localized_number()` and `localized_date()` are new.
  - `money()` now outputs Bangla digits in bn (`৳১,২০০`); English output is unchanged.
- **Content translation:** the trait `App\Support\Translatable` provides `->tr('name')`, `->hasTranslation()` and `$translatable`. It is used by `Product` (name, short_description, description) and `Category` (name, description), and the `_bn` columns are fillable.
- **Accounts:** `User` and `Admin` implement `HasLocalePreference` (`preferredLocale()`), so notifications and mail follow the saved language.
- **Translations:**
  - `lang/en` was published with `lang:publish`.
  - `lang/en/validation.php` gains an `attributes` map identical to Laravel's default rendering.
  - Full natural-Bangla `lang/bn/{validation,auth,pagination,passwords}.php`.
  - `lang/{en,bn}/common.php` (83 shared words, read-only for the translation agents).
  - `lang/{en,bn}/api.php`: the generic API error messages. The `bootstrap/app.php` exception renderer now uses `__('api.*')`, and its English text is unchanged.
- **Module lang directories:** `Modules/<12 modules>/lang/{en,bn}/messages.php` placeholders (`return [];`). All 12 providers already load `module_path(<Module>, 'lang')` under the lowercase namespace (the nwidart base `registerTranslations()`, or the legacy override in Admin/Role/User), so no provider change was needed.
- **Component:** `<x-locale-switcher />` (`variant="both|toggle"`), in `resources/views/components/locale-switcher.blade.php`. It is not placed in any layout yet; the translation agents do that.

**DB changes** (all nullable, portable, run on dev with `php artisan migrate`)
- `database/migrations/2026_12_19_000400_add_locale_to_users_and_admins_tables.php`: `users.locale` and `admins.locale`, string(5).
- `Modules/Category/database/migrations/2026_12_19_000200_add_bangla_fields_to_categories_table.php`: `name_bn` and `description_bn`.
- `Modules/Product/database/migrations/2026_12_19_000300_add_bangla_fields_to_products_table.php`: `name_bn`, `short_description_bn` (text) and `description_bn` (longText).

**Shared-file edits**
- `bootstrap/app.php`: middleware registration and `__('api.*')` messages.
- `routes/web.php`: the `locale.switch` route.
- `config/app.php`: `supported_locales`.
- `app/Helper/helpers.php`: the new helpers and `money()` digits.
- `app/Models/{User,Admin}.php`: `HasLocalePreference`.
- `Modules/Product/app/Models/Product.php` and `Modules/Category/app/Models/Category.php`: the trait and fillable columns.
- `Modules/Setting/{app/Support/SettingSchema.php, app/Http/Requests/UpdateGeneralSettingsRequest.php, app/Services/SettingService.php}`.

**Tests** (`tests/Feature/I18n/`, 43 tests including the parity data sets)
- `LocaleSwitchTest`: switch route, session, cookie, user/admin column, saved locale, `?lang=`, cookie, default setting, safe redirect and the component.
- `ApiLocaleTest`: `Accept-Language: bn` gives Bangla validation messages and `Content-Language`; fallback; default setting.
- `LocaleHelpersTest`: `bn_digits`, `money`, `localized_number`, `localized_date`.
- `TranslatableTest`.
- `DefaultLocaleSettingTest`: the admin form saves and validates the default language.
- `LangParityTest`: every en lang file in `lang/` and `Modules/*/lang/` must have a bn twin with the same nested keys, non-empty values and the same `:placeholders`.
- Full suite: **586 passed, 2 skipped** (the existing conditional skips), 0 failures. `route:list --except-vendor` shows 180 routes with no errors. Pint was run on the changed PHP files.

**Open / next**
- The four translation agents translate the module views and messages, and place `<x-locale-switcher />` in the storefront header and admin top bar, following `docs/ai/I18N.md`.
- Guest SMS language: orders do not store the visitor's locale. SMS can use `general.default_locale` (or the customer's `preferredLocale()`). A nullable `orders.locale` could be added later by the Order module if per-order language is wanted.

## Bangla i18n: Storefront, Cart, Order (2026-12-19)
The Storefront, Cart and Order modules (customer pages, admin order screens, messages, SMS/e-mail and the storefront JS) are now fully translated to Bangla, following `docs/ai/I18N.md`.

**Lang files** (en + bn, identical keys; 538 keys in total)
- `Modules/Storefront/lang/{en,bn}/shop.php` (152) and `js.php` (26, passed to the JS as `#sf-config.i18n`).
- `Modules/Cart/lang/{en,bn}/cart.php` (43).
- `Modules/Order/lang/{en,bn}/`: `status.php` (6), `payment.php` (8), `order.php` (10, including the zone labels), `checkout.php` (72), `track.php` (23), `admin.php` (182, including the CSV headers), `notifications.php` (12), `api.php` (4).

**What changed**
- **Layout:**
  - `storefront::layouts.shop` fills `#sf-config` with `locale` and `i18n`.
  - The head partial loads Hind Siliguri in bn.
  - `<x-locale-switcher />` sits in the header (the full switcher from 768px up, `variant="toggle"` on phones) and in the footer.
  - New `resources/storefront/css/i18n.css` (imported by `app.css`) styles the switcher and sets the Bangla font stack, a taller line-height and relaxed heading tracking under `html[lang="bn"]`.
  - `responsive.css`: the mobile rule that hides the account icon now targets `.iconbtn:not(.iconbtn--cart)`, because the switcher is now the first child.
- **Views:** every string in the Storefront, Cart and Order Blade views uses `__()` or `trans_choice()`. That covers the header, footer, tab bar, drawer, pagination and components (`auth-split`, `section-heading` and `quantity-stepper` now default their labels through `__()`), plus home, listing, product, static pages, maintenance, cart, checkout, success, track, the admin list, detail, timeline and modals, the invoice and the packing slip.
- **Digits and dates:**
  - Counts, quantities, percentages, page numbers, the year and dates use `localized_number()`, `bn_digits()` and `localized_date()`; money goes through `money()`.
  - Order numbers, SKUs, phones, tracking links, input values, `data-*` attributes and CSV values stay in English digits.
  - The admin JS previews (live total, selected count) convert digits only in bn.
- **Content:** product cards, the product page (title, meta, JSON-LD, breadcrumbs), listings, the mega menu, the footer, the marquee, category tiles, the cart page, the checkout summary, search suggestions and the cart JSON (`CartLine::toArray` name) use `->tr('name'|'short_description'|'description')`. Order item names stay the stored snapshot.
- **Enums:**
  - `OrderStatus::label()` returns `__('order::status.*')`.
  - `PaymentStatus::label()` returns `__('order::payment.status.*')`.
  - `PaymentMethod::label()` returns `__('order::payment.method.*')`.
  - `Order::zoneLabel()` and `DeliveryFeeService::zones()` use `order::order.zones.*`.
  - DB values are unchanged, and `Order::ZONES` keeps its keys.
- **Messages:** these all go through `__()`:
  - flash, JSON and API messages in `CartController`, `CartApiController`, `CheckoutController`, the Order API controllers, `OrderStatusController`, `OrderNoteController` and `TrackingController`;
  - `CartService` and `CheckoutService` validation messages;
  - `OrderStockException`, `InvalidOrderTransition` and `DeliveryFeeChangeNotAllowed` (whose constructor argument is now `?string`);
  - the `OrderService` and `OrderStateMachine` fee errors;
  - Form Request `messages()` and `attributes()`.
- **SMS and e-mail:**
  - `SendOrderPlacedNotifications` and `SendOrderStatusSms` write the SMS inside `Localizable::withLocale()`. A new `Modules\Order\Support\OrderLocale` supplies the locale: the customer's saved `locale`, otherwise `general.default_locale` for guests.
  - `NewOrderAdminNotification` is sent with `->locale(<shop default>)`.
  - The English SMS and e-mail text is unchanged.
- **CSV:** headers come from `order::admin.csv` in the admin's language. Values are unchanged (raw decimals, `Y-m-d H:i`, English digits).
- **JS** (`resources/storefront/js`):
  - `env.js` gains `locale()`, `digits()`, `toAsciiDigits()` and `t(key, fallback, params)`. `money()` outputs Bangla digits in bn.
  - `cart.js`, `ui.js`, `gallery.js` and `search.js` read their strings through `t()`, each with an English fallback.
  - `fx.js` parses Bangla digits back to ASCII before tweening, and its counters show Bangla digits.
- **Admin timeline:** the first row no longer repeats its stored "Order placed" note, because the translated heading already says it.

**Tests** (19 new, all passing)
- `Modules/Storefront/tests/Feature/BanglaStorefrontTest` (6): home, listing, category, search, product, suggestions JSON and the layout switcher and JS strings, with Bangla digits and content, checks that English is absent, and an English default check.
- `Modules/Cart/tests/Feature/BanglaCartTest` (3): the cart page, the empty cart, and the JSON and validation messages.
- `Modules/Order/tests/Feature/BanglaOrderTest` (10): enum and zone labels, checkout, checkout validation, success and tracking, the lookup message, the admin list and detail, the admin flash, the invoice, packing slip and CSV, and the customer and guest SMS language.
- Storefront, Cart, Order and I18n suites: all green. `LangParityTest` passes for every new file.
- Full suite: **629 passed, 2 skipped, 1 failed**. The failure is `Modules\Product\...\ShowcaseCatalogSeederTest::test_seeds_two_categories_and_ten_products_with_images_idempotently`, a media file that is not found on the faked `public` disk. It is in the Product module's storage/seeder area and is unrelated to these changes (no Product file was touched).
- `php artisan view:cache` and `view:clear` pass, `npm run build` passes, and Pint passes.

**Left as is / for other owners**
- Courier status text on `/track/{token}` (`ucfirst($shipment['status'])`) comes from the Courier module's `ShipmentTrackingProvider` and stays raw.
- The Courier order panel and the Payment collect modal that are embedded in the admin order page belong to those modules.
- `$payment->methodLabel()` belongs to the Payment module, and the online payment-method labels come from Payment's `PaymentGatewayManager`.
- Stored data stays as written: history notes ("Order placed", inventory notes "Order ORD-…"), the "Collected on delivery" payment note, and order item names (snapshots).
- Shop search does not match `name_bn` yet; that would be a `CatalogService` change in the Product module.
- The static page bodies (Settings › Pages) are single-language settings, owned by the Setting module.

## Bangla i18n: User, Role, Admin and core views (2026-12-19)
This step translated the customer account area, customer and admin auth, the admin chrome and dashboard, roles, permissions and admin users, admin customers, error pages, and the reset-code mail and SMS. It follows docs/ai/I18N.md. English output is unchanged, and the default locale is still en.

**Lang files** (14 en/bn pairs, 652 keys, parity test green)
- `Modules/Admin/lang/{en,bn}/`: `layout` (admin header, sidebars, footer, meta and JS), `components` (shared admin components and the string status-badge fallback), `dashboard`, `auth` (admin sign-in and reset), `errors` (404/500), `mail` (reset code mail and SMS).
- `Modules/User/lang/{en,bn}/`: `auth` (customer auth pages, HomeController and the shared OTP flash messages), `account` (the account area, address labels and zones, flash messages, phone SMS), `admin` (admin customers), `validation` (Form Request messages and attributes, BdMobileNumber), `api` (User API messages).
- `Modules/Role/lang/{en,bn}/`: `roles`, `admins`, and `permissions` (Bangla display names for the 31 seeded permission keys; the stored keys are unchanged and still shown alongside).

**Views and code changed**
- `resources/views/layouts/{header,adminsidebar,sidebar,footer,meta,app,css,js}.blade.php`:
  - `<x-locale-switcher />` is now in the admin top bar (full on md+, toggle on mobile).
  - `css` loads Hind Siliguri only in bn.
- `resources/views/admin/dashboard.blade.php`:
  - The range label now comes from `localized_date`.
  - The ApexCharts script gets an `i18n` JSON object (locale, load error), and in bn it converts digits for money axes, tooltips and the donut total.
- `resources/views/auth/*.blade.php` and `auth/admin/*.blade.php`:
  - The admin sign-in and reset cards also carry the switcher and the Bangla font.
  - Their JS strings come from a JSON `i18n` object.
  - The OTP countdown prints Bangla digits.
- `resources/views/errors/{404,500}`, `resources/views/mail/forget-pass-mail`.
- `resources/views/components/{delete,search,daterange}` and `components/admin/{confirm-modal,empty-state,filter-bar,image-upload,page-header,status-badge}`: their defaults are translated.
- `public/css/admin-theme.css` (appended):
  - Switcher styles.
  - A `html[lang="bn"]` font stack (Inter, then Hind Siliguri), line-height 1.65, and no tight tracking or uppercase on headings and labels.
- Customer account: `Modules/User/resources/views/**` (account pages, partials, layout, admin customers).
- Roles and admins: `Modules/Role/resources/views/**`.
- Flash and toast messages: `app/Http/Controllers/{HomeController,Admin/AdminController}.php`, `Modules/User/app/Http/Controllers/**` (account and API), `Modules/Role/app/Http/Controllers/*`.
- Form Request messages and attributes: `Modules/User/app/Http/Requests/**` and `Modules/Role/app/Http/Requests/AdminUserRequest.php`.
- `Modules/User/app/{Rules/BdMobileNumber,Exceptions/PhoneNotVerified,Services/AddressService,Services/PhoneVerificationService}.php`.
- `Modules/User/app/Models/CustomerAddress.php`:
  - `zoneLabel()` is now translated.
  - New `labelText()` and `labelName()`. Stored values (`Home` / `inside_dhaka`) are unchanged.
- `Modules/Admin/app/Services/DashboardService.php`:
  - New `periodLabels()`; card titles and info come from `admin::dashboard`.
  - The money-card definitions now come from `admin::dashboard.definitions`. They are the same English text as `ReportService::DEFINITIONS`.
  - Counts use `localized_number`.
  - The low-stock list selects `name_bn` and shows `tr('name')`.
- `app/Http/Controllers/Concerns/HandlesOtpPasswordReset.php`: the reset code mail and SMS use the visitor's current locale (`Mail::to()->locale()`), and the subject is translated.

**Digits:** counts, money, dates and relative times in these views use `localized_number`, `money`, `localized_date` and `bn_digits`. These stay in English digits: phone numbers, order numbers, SKUs, IDs, input values, `data-count` attributes and JSON. Permission keys are never translated.

**Tests** (new, all in bn):
- `Modules/User/tests/Feature/BanglaAccountTest`: 7 tests covering the account pages, Bangla prices `৳১,৬০০`, address, profile, password and phone pages, validation and flash, auth pages, the wrong-login message, the reset-code mail locale, and English as the default.
- `Modules/Admin/tests/Feature/BanglaAdminTest`: 6 tests covering the dashboard (`৳২,৫৮০`, নভেম্বর), the chrome and switcher, admin sign-in and reset, the admin flash, the 404 page and admin customers.
- `Modules/Role/tests/Feature/BanglaRoleTest`: 2 tests.
- Full suite: **645 passed, 2 skipped, 0 failures**. `view:cache` compiles.

**Left / notes**
- These strings come from other modules and are translated (or not) by their owners:
  - Settings group labels in the admin sidebar (`SettingSchema::groupMeta`).
  - Order and payment status labels (`order::status`).
  - Report chart series day labels.
  - The courier status text on the order detail page.
- The storefront OTP countdown JS (`[data-otp-countdown]`, the Storefront agent) rewrites the timer with Latin digits after the first tick.
- The 404 page for a URL that matches no route renders before the web middleware, so it uses the default language. 404s from existing routes (for example an unknown product) are Bangla.
- The Laravel vendor mail layout footer ("All rights reserved.") would need `lang/bn.json`, which belongs to the foundation.

## Bangla i18n: Setting, Category, Product, Payment (2026-12-19)
This step translated the admin settings pages, admin categories, products and inventory, the admin payments page, the "Record payment" modal, the customer payment page (`/payment/{token}`), and all messages, labels and API texts of these modules. It also added the optional Bangla content fields to the product and category forms. It follows docs/ai/I18N.md. English output is unchanged.

**Lang files** (6 en/bn pairs, 399 keys, parity test green)
- `Modules/Setting/lang/{en,bn}/settings.php` (103): page strings, group names, and every schema field label, help text and option label, plus the maintenance page and API messages.
- `Modules/Category/lang/{en,bn}/admin.php` (58).
- `Modules/Product/lang/{en,bn}/`: `admin.php` (92, including the discount-preview JS strings), `inventory.php` (58, including the `StockAvailability` and `InventoryMovementType` labels) and `api.php` (4).
- `Modules/Payment/lang/{en,bn}/payment.php` (84): method and record-status labels, admin page, collect modal, payment page and service/gateway messages. Cash on delivery is ক্যাশ অন ডেলিভারি.

**What changed**
- **Setting:**
  - `SettingSchema::groupMeta()`, `fields()` and `field()` now return labels, help texts and option labels from `setting::settings` in the current locale; the English constants stay as the fallback. That also translates the settings group names in the admin sidebar.
  - New `SettingSchema::groupNameLower()`.
  - `admin/edit` and `maintenance` views are translated, as are the saved flash (`SettingController`), the `StorefrontOpen` maintenance message (HTML and JSON), the SVG and payment-method validation messages, and the public-settings API message.
- **Category:**
  - Index and form views are translated. Names are shown with `tr('name')`, product counts with `localized_number`, and the delete modal's JS count in Bangla digits.
  - Flash messages, `CategoryHasProductsException`, and the `DeleteCategoryRequest` messages and attribute are translated.
  - The API messages are translated, and `CategoryResource` now returns `name` and `description` through `tr()` plus the raw `name_bn` and `description_bn`.
  - **Bangla fields:** the form has a collapsible "বাংলা (ঐচ্ছিক) / Bangla (optional)" card (`<details>`, open when a value or error exists) with `name_bn` and `description_bn`. `CategoryRequest` validates them as `nullable|string|max:120/2000`, and `CategoryService` saves them.
- **Product:**
  - Product list, form, inventory, movements and the adjust modal are translated.
  - Prices go through `money()`. Discount %, stock counts, stat cards, movement changes and dates use `localized_number` and `localized_date`. The discount-preview JS gets its strings through `@json` and prints Bangla digits in bn. Input values and `data-stock` stay ASCII.
  - **Bangla fields:** the form has a collapsible Bangla card with `name_bn`, `short_description_bn` and `description_bn`. `ProductRequest` validates them as `nullable|string|max:200/1000/65000`, and `ProductService` saves them.
  - `StockAvailability::label()` and `InventoryMovementType::label()` are translated; this also reaches storefront badges and the API.
  - Flash messages, `InsufficientStockException`, `AdjustStockRequest`, the `ProductService` price errors, the API messages and the `max_price.gte` message are translated.
  - `ProductResource` and `ProductDetailResource` return `name`, `short_description`, `description` and the category name through `tr()`, plus the raw `*_bn` values.
  - `CatalogService` search also matches `name_bn` and `short_description_bn`. This applies to both the shop and the API.
- **Payment:**
  - Admin index, collect modal and `pay/show` views are translated. Dates use `localized_date` and counts `localized_number`; order numbers and refs are unchanged.
  - `Payment::methodLabel()` uses the new `Payment::labelFor()` and `methodLabels()`. `METHOD_LABELS` stays English because Report reads it.
  - `PaymentRecordStatus::label()` and `CashOnDelivery::label()` and its inline message are translated.
  - These messages are translated: `PaymentPageController` (result messages and switch-to-COD), the `SslCommerzController` unverified text, the `PaymentController` flash messages, the `PaymentService` and `SslCommerzGateway` messages shown to customers and admins, the `PaymentNotAllowed` default, and the `RecordCollectionRequest` messages.
- **Seeders:**
  - New `Modules/Product/database/seeders/ShowcaseBanglaSeeder.php` holds natural Bangla name, short and full descriptions for the 2 showcase categories and 10 products, keyed by slug. Brand names such as Aurora Buds Pro, VoltMax and KeyForge are kept.
  - It fills only empty `_bn` fields through `CategoryService` and `ProductService`, so it is idempotent and never overwrites an admin edit.
  - `ShowcaseCatalogSeeder` puts the Bangla text on rows it creates and calls `ShowcaseBanglaSeeder` at the end.
  - **Run on dev MySQL:** the first run updated 12 rows, the second updated 0. All 10 products and 2 categories now have Bangla text.

**Tests** (21 new, all passing)
- `Modules/Setting/tests/Feature/BanglaSettingsTest` (5): general, delivery and payment pages, read-only notice, validation and saved flash, English default, and the Bangla maintenance page and JSON.
- `Modules/Category/tests/Feature/BanglaCategoryAdminTest` (4): the list with Bangla names and digits (`>১২<`, `data-count="12"`), the Bangla section, store and validation, the delete error with Bangla digits, and the API with `Accept-Language`.
- `Modules/Product/tests/Feature/BanglaProductAdminTest` (6):
  - the list (`৳১,২০০`, `-২০%`, স্টকে আছে, and SKU unchanged);
  - the form (Bangla section, store, edit values stay ASCII, validation);
  - inventory, adjust and movements (`১৯ ডিসেম্বর ২০২৬`, the insufficient-stock message);
  - enum labels;
  - the API and search by Bangla name;
  - the Bangla seeder: fill-only-empty and idempotent.
- `Modules/Payment/tests/Feature/BanglaPaymentTest` (6): labels, the admin page (`৳৫০০`), collect, over-outstanding and refund messages, the collect modal, the customer payment page and switch-to-COD, and the cancelled-order refusal.
- **Full suite:** 677 passed, 2 skipped, 0 failures. `LangParityTest` is green, and `view:cache` and `view:clear` pass. `route:list --except-vendor` shows 180 routes. Pint was run on the four modules.

**Left as is (by design)**
- Stored data keeps the language it was written in: history notes ("Online payment received.", "Payment method changed to cash on delivery."), the refund note prefix, the inventory note "Quantity edited on the product form", the "(copy)" suffix on duplicated products, and the default policy page texts (Settings › Pages). These are single-language settings that the owner can rewrite in Bangla.
- These messages stay English: the gateway-to-server `VerificationResult` messages (IPN JSON for SSLCommerz, and logs), developer-only `InvalidArgumentException` invariants, and the SSLCommerz request fields (`cus_city` and so on).
- Validation messages show rule numbers in English digits, as agreed in I18N.md.
- The courier test-connection partial on the courier settings page belongs to Courier, and `order::partials.items/totals` on the payment page belongs to Order.

## Bangla i18n: Courier, Report, API and core messages (2026-12-19)
This step translated the Courier and Report modules (admin pages, statuses, messages, metric definitions, charts and CSV headers), the API envelope defaults, and the API docs. It follows docs/ai/I18N.md. English output is unchanged, and the default locale is still en.

**Lang files** (en and bn with identical keys, 435 keys, parity test green)
- `Modules/Courier/lang/{en,bn}/courier.php` (149 keys): booking statuses, log sources, the 11 Steadfast statuses, the shipments index and detail pages, the response modal, the order panel, the settings test-connection card, flash messages, `CourierException`, Steadfast client errors, validation messages and attributes.
- `Modules/Report/lang/{en,bn}/`:
  - `reports.php` (142 keys): tabs, presets, granularities, metric titles, definitions and hints, charts, empty states, tables and filter validation.
  - `expenses.php` (77 keys): the expense list and form, the categories modal, flash messages and validation.
  - `csv.php` (65 keys): CSV headers and row labels.
- `Modules/Admin/lang/{en,bn}/api.php` (2 keys): the default `OK` and `Something went wrong.` messages of `App\ApiResponseTrait`.

**Code changed**
- **Courier:**
  - `ShipmentStatus::label()`, `StatusLogSource::label()` and `CourierStatus::label()` now translate. `CourierStatus::LABELS` stays as the English source, and the new `CourierStatus::options()` gives translated select options.
  - Translated `CourierException`, `SteadfastClient`, `SteadfastProvider`, the `ShipmentService` messages, the three admin controllers, and `BookShipmentRequest` / `ManualShipmentRequest`.
  - Views: `shipments/index`, `shipments/show`, `partials/order-panel`, `partials/response-modal` (JS strings come in as a JSON `i18n` object) and `partials/settings-test-connection`.
  - The courier status on `/track/{token}` and in the tracking API is now translated, because it comes from `CourierStatus::label()`.
- **Report:**
  - `ReportService::definitions()` (translated); the `DEFINITIONS` const stays English. The dashboard cache key now includes the locale. "Unknown" category and the payment method labels are translated.
  - New `DateRange::presets()`, `DateBucket::granularities()` and `ReportFilterRequest::tabs()`; their consts are unchanged.
  - `DateRange::label()` uses `localized_date`.
  - `DateBucket::label()` gives Bangla month names and digits in bn. `$locale = 'en'` forces English, which the sales CSV uses.
  - `CsvExporter` Yes/No, `ExpenseCategoryInUse`, the expense and report controllers, and the `ExpenseRequest` / `ReportFilterRequest` messages are translated.
  - All report and expense views are translated. Counts, percentages and dates use `localized_number` / `localized_date`. The chart JS turns money, donut labels and tooltips into Bangla digits in bn. The JS for renaming categories in the modal takes its strings from `@json`.
- **API:**
  - `App\ApiResponseTrait` default messages go through `admin::api.*`, with an English fallback.
  - `AddressResource` gains `label_text` (additive).
  - The other API controllers had already been translated by their module agents (`product::api`, `category::admin`, `setting::settings`, `order::api`, `user::api`, `cart::cart`, `storefront::shop`), and `bootstrap/app.php` already uses `__('api.*')`. No change was needed there.
- **`docs/api/v1.md`:** new section 13, "Language (English / বাংলা)", covering `Accept-Language`, `Content-Language`, what is translated and what never changes, and a Bangla tracking example. The address example gained `label_text`.

**CSV rule:** headers and text labels (status, method, metric names) follow the admin's language. Numbers, money, dates, period labels, order numbers, SKUs and phones stay machine-readable with English digits.

**Tests** (15 new, all passing)
- `Modules/Courier/tests/Feature/BanglaCourierTest` (7): the shipments page, the not-configured warning, the order panel (input values keep English digits), flash messages and enum labels, test-connection, the tracking API's courier block via `Accept-Language`, and the API envelope defaults.
- `Modules/Report/tests/Feature/BanglaReportTest` (8): the summary in Bangla with `৳২,৫৮০`, every tab, sales and status labels, CSV headers in Bangla with English values, English as the default, the dashboard cache per locale, bucket labels, and the expenses page, form, validation and flash messages, including the category-in-use message.
- Full suite: **693 passed, 2 skipped, 0 failures**. `view:cache` and `view:clear` pass. Pint passes.

**Left as is (by design)**
- Stored data stays in the language it was written in:
  - courier status-log messages ("Status check", "Webhook: delivery status", "Booked (consignment …)");
  - the order history notes written by the courier ("Steadfast: picked up", "Sent to Steadfast …").
- `courier_shipments.last_error` is stored in the language of the admin who booked, or in the default language for jobs and webhooks.
- The Steadfast webhook JSON replies (machine-to-machine), log messages, and the `courier:sync` artisan description stay English.

---

## Bangla i18n fix round (error pages, unmatched routes, expense categories) — 2026-12-19

**Problems fixed**
1. **Web 404 for unmatched URLs was English** (`/no-such-page-xyz` with a bn session, bn cookie or `?lang=bn`). Unmatched URLs never pass through the web group, so `SetLocale` did not run, the session was not started and the `locale` cookie was still encrypted.
   - New `Localization::applyForException($request)`: for web requests it attaches the visitor's existing session read-only (decrypts the session cookie, starts the store, never saves it), decrypts the `locale` cookie itself when `EncryptCookies` has not run (validated with `CookieValuePrefix`; tampered values are ignored), then runs the normal `resolveForWeb()` priority (`?lang=` > session > account > cookie > default). API/webhook paths use `resolveForApi()`.
   - `resolveForWeb()` now falls back to decrypting the raw cookie, so it works with or without `EncryptCookies`.
   - `bootstrap/app.php`: the exception render closure calls `Localization::applyForException()` first for every exception, so the 404 page, header, footer, cart drawer and bottom nav all render in Bangla.
2. **API 404 for unknown routes ignored `Accept-Language`**: the same call applies `resolveForApi()` before `__('api.not_found')`. Every JSON error response now also carries `Content-Language`.
3. **419 / 403 / 429 / 503 pages were Laravel's English views**: new standalone, DB-free `resources/views/errors/shell.blade.php` layout (same look as the 500 page, Bangla font stack, relaxed bn letter-spacing) plus `403`, `419` (Go back + Home), `429`, `503` and a generic `4xx` (405, 410…). Strings are new keys in `Modules/Admin/lang/{en,bn}/errors.php` (identical keys). Since the locale is resolved before rendering, a stale CSRF form in a bn session shows "পেজটির মেয়াদ শেষ হয়ে গেছে।". The 403 page links admins back to the dashboard.
4. **Seeded expense categories showed in English in bn admin**: new `ExpenseCategory::display_name` accessor / `ExpenseCategory::labelFor($slug, $name)`. A seeded default category whose name the owner has not changed shows `report::expenses.default_categories.<slug>` (প্যাকেজিং, মার্কেটিং, অফিস, কুরিয়ার, অন্যান্য); renamed categories show as typed. The `name` column is unchanged. Used on the expenses list (filter + badge), the expense form select, the categories modal (the rename input still gets the raw name), the add/save/delete and in-use flash messages, and `ReportService::expensesByCategory()` (reports delivery and expenses tabs). CSV exports keep the stored name.

**Files**
- Modified: `app/Support/Localization.php`, `bootstrap/app.php`, `Modules/Admin/lang/{en,bn}/errors.php`, `Modules/Report/lang/{en,bn}/expenses.php`, `Modules/Report/app/Models/ExpenseCategory.php`, `Modules/Report/app/Services/ReportService.php`, `Modules/Report/app/Services/ExpenseService.php`, `Modules/Report/app/Http/Controllers/Admin/ExpenseCategoryController.php`, `Modules/Report/resources/views/admin/expenses/{index,form,partials/categories-modal}.blade.php`, `Modules/Report/tests/Feature/BanglaReportTest.php` (in-use message now shows "কুরিয়ার").
- Created: `resources/views/errors/{shell,403,419,429,503,4xx}.blade.php`, `tests/Feature/I18n/ErrorPagesLocaleTest.php` (7 tests).
- No DB changes.

**Verification**
- `php artisan test`: see the final line below. Pint clean on the touched PHP files. No storefront assets changed (no `npm run build` needed).
- Live check with `php artisan serve` (the Laragon vhost runs PHP 8.3, which the vendor platform check rejects; use PHP 8.4): with only a bn session (locale cookie removed), `/no-such-page-xyz` renders `<html lang="bn">`, "পেজটি পাওয়া যায়নি · HasanShop" and no English chrome; `POST /cart/items` without a token gives the Bangla 419; `GET /api/v1/nope` with `Accept-Language: bn` returns the Bangla message and `Content-Language: bn`; with no preference everything stays English.

**Notes**
- A `?lang=` on an error page is honoured but not persisted (no session save / cookie on error responses).
- Final full suite: **700 passed, 2 skipped, 0 failures**.

## PHP 8.3 compatibility (2026-12-19)
- Reason: Laragon Apache and Hostinger run PHP 8.3; the lock had resolved Symfony 8 / spatie/image 3.9.12 / lcobucci/jwt 5.7 which need PHP 8.4 (site returned 500 "requires PHP >= 8.4.1").
- composer.json: `"php": "^8.3"` and `config.platform.php = "8.3.0"` (lock always resolves for 8.3 even if the CLI is 8.4). `composer update -W`: Symfony 8.2 → 7.4 LTS, spatie/image 3.9.7, lcobucci/jwt 5.6.2, small aws/flysystem-s3 bumps. Laravel 13 / Passport 13 / Medialibrary 11 / Permission 8 unchanged. Backups: composer.json.bak-php84, composer.lock.bak-php84.
- Verified: platform_check now requires >= 8.3.0; all 852 project PHP files lint on PHP 8.3.16; full suite on PHP 8.3.16: 700 passed, 2 skipped; hasanshop.test (Apache PHP 8.3.16) pages, admin login and API return 200.
- Also: `SettingService::fileUrl()` builds local public-disk URLs with `asset()` (current host) so logo/favicon work regardless of APP_URL.
- Rule for agents: no PHP 8.4-only syntax (property hooks, asymmetric visibility, `new Foo()->x` without parentheses, array_find/array_any/array_all, mb_trim…).

## Storefront: "drop in the bag" add-to-cart animation (2026-12-19)
- What: after a **successful** add to cart (server confirmed), an aurora shopping bag pops up by the product, the product image arcs into it, the bag gulps (squash/stretch, handles pinch, sparkles), then flies on an arc into the visible cart icon (header on desktop, tab bar on mobile), which wobbles with a ring pulse while the badge bumps. Failed adds show only the error toast. Replaces the old `flyToCart` image shrink.
- Safety: Web Animations API only (no GSAP dependency, since motion.js is lazy); skipped with `prefers-reduced-motion` / `.motion-off` / no WAAPI; `.motion-lite` devices skip sparkles and get a shorter drop; always resolves, capped at 2.6s, and removes its overlay in `finally`. No-JS POST and "Buy now" unchanged.
- Files: created `resources/storefront/js/bagfx.js`; modified `resources/storefront/js/cart.js` (import + call site, old `flyToCart` removed), `resources/storefront/css/motion.css` (appended `.bagfx*`, `.is-catch` styles). No PHP, Blade or DB changes.
- Verification: `npm run build` OK; `php artisan test`: 700 passed, 2 skipped. Visual check in a browser still to be done by the owner (not automated).
- Revision (same day, owner feedback "bag too small"): bag is now 140px (108px under 768px); the bag is split into back (handles + mouth) and front (body) layers so the product image passes between them and visibly sinks into the bag; added a "hop" before the flight; slower, clearer timing (~2.6s total, safety cap 4.5s). `npm run build` OK; JS/CSS only.
- Revision 2 (owner feedback): the bag now appears in the **centre of the screen** at up to 300px (desktop; about 58% of the width on phones) over a soft blurred backdrop, and carries the **store logo** on its front (the header `.brand__logo` image, or the brand mark + store name when no logo is set). The product drops from its card into the centred bag, then the bag flies to the cart icon while the backdrop fades. `npm run build` OK; JS/CSS only.

## Steadfast webhook: production hardening for shophasan.com (2026-12-19)
- Endpoint (unchanged, public, no login/CSRF; bearer token = Settings → Courier → Webhook token): `POST https://shophasan.com/webhooks/steadfast`.
- `SteadfastWebhookController`: reads form-encoded bodies as well as JSON; an unknown consignment (parcels booked directly in the Steadfast panel, Steadfast's sample/test call) now returns **200** `{"status":"success",...}` and is only logged (was 404, which Steadfast counts as a failed delivery). 401 bad token and 422 missing ids unchanged.
- Tests: `SteadfastWebhookTest` updated (official sample payload for an untracked consignment → 200, nothing changes) + new form-encoded test. Webhook tests 11 passed; full suite 701 passed, 2 skipped. No DB changes.
- Deployment checklist: Hostinger document root → `public/`; production `.env` `APP_URL=https://shophasan.com`, `APP_ENV=production`, `APP_DEBUG=false`; `php artisan config:cache && php artisan route:cache`; cron `* * * * * php /path/to/artisan schedule:run` (30-minute `courier:sync` fallback).

## Courier: multiple courier accounts + the full Steadfast API (2026-12-19)
**What:** courier *accounts* (a courier-company driver + its own keys; several Steadfast accounts/profiles supported, Pathao/RedX pluggable later) and every Steadfast API v1 endpoint in the admin. Responses are read tolerantly (the owner's guide lists endpoints without field specs): unknown fields are shown in a generic table, nothing is invented, failures give friendly messages.

- **Drivers & capabilities:** `CourierProvider` gained `account()`; optional features are interfaces in `app/Contracts/Capabilities/` (`HasBalance`, `BulkBooking`, `TrackingHistory`, `AccountReports`, `Pickups`, `Returns`, `Payments`, `Lookups`, `FraudCheck`). The UI shows/serves a feature only when the driver implements it (404 otherwise). `SteadfastProvider` implements all of them; `CourierReply` is the driver-agnostic reply DTO.
- **SteadfastClient:** added ping (sent without keys), bulk-order (extended; `data` = JSON string, ≤500), status_with_return_status_by_cid, trackings_by_invoice, parcel_states(+/{state}?page), stats (sends start_date/end_date and from/to, names undocumented), create_pickup_request, create_return_request, get_return_requests(?page), get_return_request/{id}, payments(?page), payments/{id}, police_stations (cached 24h per account), fraud_check/score/{phone}. 422 now maps to the courier's field message; 429 explains the 60-minute lockout.
- **CourierManager:** `forAccount()`, `forShipment()`, `defaultAccount()`, `resolveAccount()`, `legacyAccount()`. With no saved account the legacy Settings → Courier keys keep working unchanged. Guarded with `Schema::hasTable('courier_accounts')` so nothing breaks before `migrate`.
- **Services:** new `CourierAccountService` (create/update with keep-empty-secret, default switching, delete refused while parcels are on the road, import from Settings, webhook token generation, test = ping + balance, token lookup by hash_equals). `ShipmentService`: book/manual/retry take an optional account and store `courier_account_id`; `syncStatus` uses the shipment's account; new `bulkBook()` (per-order lock + `booking` row first, one API call, matched back by invoice, each row booked/failed independently, skips already-booked/not-confirmed/invalid, optional mark shipped). `courier:sync` polls every ready driver.
- **Webhook** (`POST /webhooks/steadfast`, unchanged URL): accepts any active account's webhook token (scoped to that account's shipments + pre-account shipments) or the legacy Settings token; account-level notifications without a parcel (e.g. payouts) → 200.
- **Statuses:** `exceptional` (red, warning log, order-panel alert, no automatic change) and the 6 return statuses (labels en/bn). Only delivered/partial_delivered still move orders.
- **Admin UI** (`admin/courier/...`, permission-gated): Accounts (list/add/edit/delete/default/test/import/new token; token shown once after creation), Dashboard (balance, parcels per state → parcels list, stats by date range), Bulk booking, Pickup request, Returns (list/detail/create, also from a shipment), Payouts (list/detail with matched store orders; `payments.view`), Fraud check (+ "Check customer" on the order panel), Delivery areas (searchable), Shipment page: tracking history / return status / request return. Order panel: account picker when >1 active account, "Booked with", exceptional alert. Settings → Courier card links to Accounts.
- **DB:** `2026_12_16_000802_create_courier_accounts_table` (credentials + webhook_token encrypted via casts), `2026_12_16_000803_add_courier_account_id_to_courier_shipments_table` (nullable, indexed, no FK for portable ALTER; cleared by the service on delete). Ran on dev MySQL with `php artisan migrate`.
- **Files created:** `Models/CourierAccount`, `database/factories/CourierAccountFactory`, `Services/CourierAccountService`, `Support/{CourierReply,BulkBookingResult}`, `Contracts/Capabilities/*` (9), `Http/Controllers/Admin/{CourierAccountController,CourierDashboardController,CourierToolsController,BulkBookingController,PickupController,ReturnRequestController,PayoutController,Concerns/InteractsWithCourierAccount}`, `Http/Requests/{CourierAccountRequest,CourierDashboardRequest,FraudCheckRequest,BulkBookingRequest,PickupRequest,ReturnRequestRequest}`, views `admin/{accounts,dashboard,tools,bulk,pickups,returns,payouts}/*`, `admin/partials/{account-switcher,data,reply,pager}`, `lang/{en,bn}/accounts.php`, tests `CourierAccountTest` (8), `MultiAccountBookingTest` (10), `CourierToolsAdminTest` (11).
- **Files modified:** `SteadfastClient`, `SteadfastProvider`, `Contracts/CourierProvider`, `CourierManager`, `ShipmentService`, `StatusMapper`, `CourierStatus`, `SteadfastWebhookController`, `SyncCourierStatusesCommand`, `CourierShipment` (account relation), `ShipmentController` (redacts account secrets too), `OrderShipmentController`, `Book/ManualShipmentRequest`, `CourierServiceProvider`, `routes/web.php`, views `order-panel`, `shipments/{index,show}`, `settings-test-connection`, `lang/{en,bn}/courier.php`, `tests/Support/CourierTestHelpers`.
- **Shared-file edits:** `resources/views/layouts/adminsidebar.blade.php`: the single Courier link became a permission-gated Courier submenu (Shipments, Dashboard, Bulk booking, Returns, Pickup request, Courier payouts, Fraud check, Delivery areas, Courier accounts). Additive; first item is still `admin.courier.index`.
- **Verification:** full suite **731 passed, 2 skipped, 0 failures** (incl. LangParityTest); `route:list --except-vendor` OK (33 courier admin routes); pint clean on the Courier module; local smoke: new admin pages redirect to login when signed out, webhook returns 401 for a bad token. No real API calls in tests (Http::fake only).
- **Open / owner actions:** the owner pasted live Steadfast keys in chat → rotate them, then add the new ones under Admin → Courier → Courier accounts (or Import from Settings). Pickup request fields and stats parameter names are not in the owner's guide: the form sends pickup_name/phone/address/note, and any rejection is shown with Steadfast's own message. Run `php artisan migrate --force` on Hostinger.

---

## 2026-12-19: Hostinger setup scripts + Courier tab removed from Settings

**Done**
- `npm install` on the server now runs the full setup through `postinstall` → `scripts/postinstall.mjs` (new). The steps are `composer install --no-dev --optimize-autoloader`, `optimize:clear`, `migrate --force`, `passport:keys --force` (owner approved), `storage:link` (non-fatal), `npm run build`, `optimize`.
  - It runs only when `.env` has `APP_ENV=production`, or via `npm run deploy` (`--force`); on local machines it prints "skipped", so dev vendor/ is never stripped.
  - Extra scripts: `deploy`, `optimize`, `clear`.
- Settings → Courier tab removed: `SettingSchema::HIDDEN_GROUPS = ['courier']`, and `groups()` returns visible groups only, so the routes, the tabs and the sidebar drop it and `admin/settings/courier` returns 404. Courier FIELDS stay, so stored `courier.*` values (encrypted), the legacy fallback, the webhook legacy token and "Import from Settings" keep working.
- The courier "configure" links (order panel, shipments index) now point to `admin.courier.accounts.index` (`courier.view`). The legacy Test-connection include was removed from the settings view. The en/bn courier strings now say "Courier → Courier accounts".
- Data: the 3 test orders were deleted on dev DB on request (backup `storage/app/backups/orders-before-reset-20261219-184231.json`); stock and sold_count were restored; the order counter was kept at 3 because Steadfast already holds invoice ORD-202612-00003.

**Files**: package.json, scripts/postinstall.mjs (new), Modules/Setting/app/Support/SettingSchema.php, Modules/Setting/resources/views/admin/edit.blade.php, Modules/Courier/resources/views/admin/{partials/order-panel,shipments/index}.blade.php, Modules/Courier/lang/{en,bn}/{courier,accounts}.php, tests: AdminSettingsTest, CourierAdminTest, BanglaCourierTest.

**Shared-file edits**: `package.json` (scripts only, no dependency changes).

**Verification**:
- Setting tests 36 passed; Courier tests 94 passed; LangParity 56 passed; Report/I18n tests that touch settings 25 passed. The full suite was not re-run (as requested).
- pint passed; `route:list --path=admin/settings` OK; `php artisan optimize` caches build fine (cleared afterwards).
- `node scripts/postinstall.mjs` locally prints skipped and exits 0.

**Update (same day):** the owner asked for the commands directly in `package.json`, like their other project. `scripts/postinstall.mjs` was deleted, and the `deploy`, `optimize` and `clear` scripts were removed. `postinstall` is now `composer install --no-dev --optimize-autoloader --no-scripts --ignore-platform-reqs && php artisan optimize:clear && php artisan migrate --force && php artisan passport:keys --force && npm run build && php artisan optimize:clear`. Note: it runs on every `npm install`, including locally, where `--no-dev` removes phpunit and pint (restore them with `composer install`).

**Update: Hostinger deploy fix.** The build failed with `In Request.php line 119: syntax error, unexpected token "{"`. Cause: `composer.lock` was gitignored, so Hostinger resolved packages fresh, and `--ignore-platform-reqs` bypassed the `platform.php 8.3.0` pin, which installed Symfony 8.x (PHP ≥ 8.4.1) on PHP 8.3.
- Fix: removed `composer.lock` from `.gitignore` (shared-file edit) so the PHP 8.3-safe lock (Symfony 7.4) is committed, and removed `--ignore-platform-reqs` from `postinstall` (shared-file edit, `package.json`).
- Verified: `composer validate` OK; `composer install --dry-run --no-dev` resolves from the lock.
- The owner must commit and push `composer.lock`.

**Update: Hostinger build PHP has no ext-sodium.** Added `--ignore-platform-req=ext-sodium` to the composer step of `postinstall` (package.json). Only lcobucci/jwt EdDSA/Blake2b signers need sodium; Passport uses RSA; app code never calls sodium_*.

**Update: Hostinger Git deploy runs a plain `composer install`.** Added `"ext-sodium": "8.3.0"` to `composer.json` `config.platform` (a config change, no dependency change). `composer update --lock` refreshed only the content-hash and platform-overrides; all 146 package versions are identical. Removed the now-redundant `--ignore-platform-req=ext-sodium` from `postinstall`.

**Update: Hostinger deploy PHP has proc_open disabled.** Removed `@php artisan package:discover` from post-autoload-dump and the `post-update-cmd` vendor:publish line in `composer.json`, because Composer runs `@php` scripts as child processes. Laravel PackageManifest rebuilds bootstrap/cache/packages.php automatically (verified locally). The lock hash is unaffected.
