# Phase 02: Category + Product + Inventory modules

**Before you start:** read `CLAUDE.md` (§2–§7, §11), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P4, P5, P10, P15. Phase 03 runs **in parallel** and owns the User module; do not touch it.

## Goal
Give the owner a very simple product and category admin, with pricing, discount and inventory services that are correct.

## Owned files
- `Modules/Category/**`, `Modules/Product/**` (new modules)
- `modules_statuses.json`: add only the `Category` and `Product` lines. If phase 03 edits at the same time, re-read the file just before writing and merge.
- `resources/views/layouts/adminsidebar.blade.php`: additive; add the Products, Categories and Inventory menu items, gated with `@can`. Re-read it right before editing.
- `resources/views/components/admin/*` (new reusable Blade components: stat-card, status-badge, empty-state, money, image-upload, form-field, filter-bar)

## Tasks
1. **Category** (migration prefix `2026_12_16_000200_`):
   - Table `categories`: id, name, slug (unique), description (nullable text), is_active (bool, indexed), sort_order (int, indexed), timestamps, softDeletes.
   - Image via media library, collection `image` (singleFile).
   - `CategoryService`: create, update, delete with a reassign option, toggle.
   - **Delete rule:** if the category has products, require `reassign_to` (another category id), or block with a clear error.
   - Admin CRUD pages: an index with search, status filter and sort order (inline editable), a product count, and an activate toggle. Create and edit share one simple form.
   - Route names `admin.categories.*`, guarded by the `categories.*` permissions.
   - Category-wise product list: the index links to `admin.products.index?category=ID`.
2. **Product** (migration prefix `2026_12_16_000300_`):
   - **`products`:**

     | Kind | Columns |
     |---|---|
     | Identity | id, category_id (FK, restrictOnDelete, indexed), name, slug (unique), sku (unique nullable) |
     | Content | short_description (text nullable), description (longText nullable) |
     | Pricing | regular_price, selling_price and cost_price, each `decimal(12,2)` (cost defaults to 0) |
     | Stock | track_stock (bool, default true), stock_quantity (unsigned int, default 0), low_stock_threshold (nullable unsigned int) |
     | Flags | is_active (indexed), is_featured (indexed) |
     | Counters | sold_count (unsigned int, default 0, indexed; for popularity and best sellers), views (unsigned int) |
     | Other | timestamps, softDeletes; index (is_active, created_at) |

   - `inventory_movements`: id, product_id (FK), type (`initial|adjustment|sale|cancel_restore|return_restock|correction`), quantity_change (int, signed), stock_after (unsigned int), reference_type and reference_id (nullable morph, e.g. order), note, created_by_type and created_by_id (nullable), created_at. Indexes on (product_id, created_at).
   - Media collections: `main` (singleFile) and `gallery`. Conversions `thumb` (400w), `card` (800w) and `large` (1600w) are webp. Conversions run queued in production and synchronously in tests (they are not queued when `app()->runningUnitTests()`). Fall back to a generated placeholder SVG URL when there is no image.
   - `PricingService` (pure, uses `App\Support\Money`):
     - `discountAmount(Product)`, `discountPercentage(Product): int`, `hasDiscount`
     - `priceBreakdown(Product)`, returning an array with regular, selling, discount_amount, discount_percentage and has_discount as decimal strings
   - Model accessors delegate to `PricingService`.
   - `InventoryService`:
     - `adjust(Product, int $delta, string $type, ?Model $ref, ?string $note, ?Authenticatable $actor)`
     - `deduct(Product, int qty, Model ref)`, which throws `InsufficientStockException`. It uses a conditional `UPDATE … WHERE stock_quantity >= qty` and must be called inside a transaction with the row locked.
     - `restore(...)`
     - `isTracked(Product)`: global `setting('inventory.enabled')` AND `product.track_stock`
     - `isLowStock`, `isOutOfStock`, `availability(Product)` (`in_stock|low_stock|out_of_stock|unlimited`)
     - Every change writes a movement row. Stock never goes below 0.
   - `ProductService`: create (handles images and the initial stock movement), update, delete (soft), toggle active/featured, `duplicate` (optional). The slug is auto-generated and unique.
   - **Admin UI (simplicity is the priority):**
     - **Index:** a compact table with thumbnail, name, category, price (selling, with the regular price struck through), discount badge, stock badge (green/amber/red), status switch and a dropdown of actions. Filters for search, category, status and stock state. Pagination of 20.
     - **Create and edit share one form:**
       - Left column: name, category select, short description, description (a textarea; a lightweight WYSIWYG via CDN is optional).
       - Right column: main image with drag-drop preview, gallery multi-upload with delete, regular price, selling price, cost price, a live discount preview computed in JS **for display only**, stock fields shown only when inventory is enabled (a "Track stock" toggle and quantity), and Active and Featured switches.
       - Form Requests: `regular_price` `required|numeric|min:0|decimal:0,2`; `selling_price` `required|numeric|min:0|lte:regular_price`; `cost_price` `nullable|numeric|min:0`; images `image|mimes:jpg,jpeg,png,webp|max:4096`.
     - **Inventory page** `admin/inventory`: a product stock list with a low-stock filter. An adjust modal takes +/− quantity and a reason, and a per-product movement history page shows the movements.
     - Permissions: `products.*` and `inventory.view|adjust`.
   - `ProductFactory` and `CategoryFactory`. A demo `CatalogSeeder` (6 categories, 24 products with prices) is used only when `app()->isLocal()` or it is called explicitly. Images are placeholders, which is acceptable for demo data.
3. **Public read services, for the storefront and API later:**
   - A `ProductQuery` / `CatalogService` with `forListing(filters: category, q, sort: latest|price_asc|price_desc|popular, min/max price)`, `featured(n)`, `latest(n)`, `bestSelling(n)`, `discounted(n)` and `findActiveBySlugOrId`.
   - It eager-loads category and media and returns only active products in active categories.
   - Cache the home sections for 10 minutes, busted on product or category save.

## Tests
- Unit:
  - PricingService: 1000/800 gives 200 and 20%; equal prices give no discount; 1500/1200 gives 20%; rounding of 999/333
  - Money is used
- Feature:
  - an admin creates a product through the simple form, with an image (`Storage::fake('public')`)
  - selling > regular gives a 422/validation error
  - a category delete with products is blocked
  - a category delete with reassign moves the products
  - stock adjust writes a movement
  - stock never goes negative (a deduct beyond stock throws and the stock is unchanged)
  - tracking disabled globally means a deduct is a no-op
  - an unauthorized admin gets 403 on product create
  - the listing filter and sort work

## Done when
Tests pass, the admin pages render (feature tests hit index, create and edit and get 200), and PROGRESS.md is updated with the service APIs.
