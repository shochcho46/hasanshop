# HasanShop: Product Specification (condensed from the owner's brief)

> **Most important requirement:** keep everything SIMPLE for a non-technical shop owner. In a few clicks the owner must be able to:
> 1. add a product in seconds
> 2. see orders
> 3. confirm an order and adjust its delivery fee
> 4. send it to Steadfast
> 5. mark it shipped or delivered
> 6. see exactly how much money was earned, and the actual profit

## P1. Existing project: hard constraints
- Do not create a new project, replace auth, remove modules, break routes, or change composer dependencies unnecessarily.
- Follow the existing conventions and reuse layouts, helpers, middleware and permissions.
- Use the Nwidart module architecture, with no single giant module.
- Every module gets Models, Controllers, Services, Requests, Resources, Routes, Migrations, Seeders, Views and Tests.
- Business logic lives in services.

## P2. Storefront
- **Home:**
  - logo and branding, responsive navigation, search, categories, promotional banner
  - featured, latest, best-selling and discounted products
  - product cards with add-to-cart, and a cart indicator
  - footer with contact details, social links, and policy pages
  - content is manageable from the admin
- **Listing:**
  - image, name, regular price, selling price, discount %, badge, availability, add-to-cart, details link
  - category filter, search, sorting (latest, price ascending/descending, popularity), pagination
- **Product page:**
  - name, gallery, short and full description
  - regular price (struck through when discounted), selling price, discount amount and %
  - availability, stock info, quantity selector, add-to-cart, buy now
  - discounts are computed by the backend
- **Cart:**
  - add, remove, change quantity, update
  - subtotal, discounts, delivery charge, payable total
  - guest session cart and a persistent cart for logged-in users
  - checkout re-validates stock and prices on the server

## P3. Checkout (most important)
- Required fields are **name, mobile and address only**. Email, password and an account are never required.
- Payment method choice shows only methods that are enabled and configured.
- **Success page:**
  - order number, items, subtotal, discount, delivery fee, total
  - payment method
  - a tracking link that uses an unguessable token
- Guests track orders without registering.
- **Optional registration:**
  - login, logout, profile, saved addresses, order history and details, tracking
  - password change and recovery
- Guest orders link to an account only after the **verified** mobile number matches. Knowing a mobile number never exposes orders.

## P4. Products
- **Simple form:**
  - name, category, image(s), short and full description
  - regular price, selling price, **cost price**
  - stock quantity (when stock is managed), status
- Discount is derived: `discount_amount = regular − selling`, `% = amount / regular`.
- `selling > regular` is rejected. No discount shows when they are equal.
- Use decimal columns and never float math.
- Stock management can be toggled globally and per product.
- **Admin features:**
  - create, edit, safe delete (soft delete), activate/deactivate
  - images, search, category filter
  - stock adjustment, low-stock indicator

## P5. Categories
- Fields: name, image (optional), description (optional), status, display order.
- CRUD, activate, search, and a category-wise product list.
- Deleting a category that still has products is blocked unless the products are reassigned (the delete dialog offers a target category).

## P6. Orders
- **Fields:**
  - order number, customer name, mobile, address, optional customer_id, date
  - items with price, discount and cost snapshots, quantity
  - subtotal, total discount, delivery fee, grand total
  - payment method, payment status, courier information, status, admin notes
- **Statuses:** Pending → Confirmed → Shipped → Delivered. Exceptions: Pending/Confirmed → Cancelled, and Shipped/Delivered → Returned. Invalid transitions are rejected.
- A status history row records from, to, who changed it, when, and a note.
- **Admin order list:**
  - columns: number, name, mobile, amount, payment method, payment status, status, date, courier status
  - search by number, name or mobile
  - filters for status, payment method and date range
- **Admin order actions:**
  - view, change status, internal notes
  - print invoice and packing slip, export CSV
- On confirm, the admin can change the delivery fee. The total is recalculated and the change is recorded in history.
- Cancel and return ask for confirmation, with stock and finance implications shown.

## P7. Payments
- **COD:**
  - an enable/disable switch; checkout hides COD when it is disabled
  - orders start Unpaid
  - the admin marks Paid, or records a partial amount with its date
  - Delivered ≠ paid
- **Online payments:**
  - enable/disable switch, gateway selection, credentials, sandbox/live mode, callback/webhook
  - a modular driver design, so bKash and Nagad can be added later
  - **all verification happens server-side**, with no fabricated success
  - hidden unless a gateway is configured

## P8. Delivery fees
- Settings:
  - default fee
  - inside-Dhaka and outside-Dhaka fees, with a toggle for location-based fees
  - free-delivery threshold
  - default fee for new orders
- The fee is shown clearly at checkout.
- The admin can override it per order when confirming; the total is recalculated and logged.
- Each order stores a fee snapshot, so changing the global setting never changes existing orders.

## P9. Steadfast Courier
- **Settings:** enable, API key, secret key, base URL, pickup information. Credentials are never exposed.
- **"Send to Steadfast" on a confirmed order:**
  - sends name, phone, address, COD amount and note
  - stores provider, consignment_id, tracking_code, the raw response, the booked_at time and the courier status
- **Admin tools:** check and refresh status, view the response, retry failed bookings safely.
- **Duplicates:** repeated clicks never create a second booking (idempotency).
- **Fallbacks and sync:**
  - manual courier entry when the API is down
  - status sync through a webhook (supported), plus a scheduled sync
- **Status mapping:** done carefully. Booking alone never marks the order Delivered.

## P10. Inventory
- Stock quantity, adjustments, history (movements), low-stock and out-of-stock states, and checkout validation.
- Transactions plus locks prevent overselling.
- The policy is documented:
  - stock is deducted when the order is placed
  - cancelling restores it once
  - a return restocks only when the admin explicitly says so
  - restoration can never happen twice
- When stock management is disabled, products are purchasable with no limits.

## P11. Finance
- **Dashboard cards:**
  - orders: total, pending, confirmed, shipped, delivered, cancelled
  - money: total sales, collected payments, outstanding COD
  - costs and profit: product cost, delivery charges, discounts, gross profit, net profit
- `cost_price` is stored on the product and snapshotted onto order items.
- The formulas are listed in CLAUDE.md §8. Returns reverse revenue and profit. Never confuse order value with collected money.
- **Expenses:**
  - fields: title, category, amount, date, description, optional attachment
  - categories: Packaging, Marketing, Office, Courier, Other
  - courier expenses must not be double-counted
- **Reports:**
  - by period: daily, weekly, monthly, yearly, custom date range
  - by product and by category
  - profit/loss, payment collection, outstanding, delivery expense, order status
  - every report exports to CSV
  - all figures come from DB aggregates

## P12. Admin panel
- Responsive sidebar with:
  1. Dashboard
  2. Products
  3. Categories
  4. Inventory
  5. Orders
  6. Customers
  7. Courier
  8. Payments
  9. Expenses
  10. Reports
  11. Settings
  12. Users & Permissions
- Clean tables, filters, badges, stat cards, charts, dropdown actions.
- Confirmation dialogs, validation, toasts, loaders, empty states, pagination.
- Setting pages: General, Checkout, Delivery, Payment, Courier, Inventory, Notification (persisted in the DB, validated, cached).

## P13. Customer dashboard
- Overview, profile, orders, order details, tracking, addresses, account settings, password.
- Customers only ever see their own records.

## P14. API v1 (Passport `auth:api`)
**Public endpoints:**

| Method | Path |
|---|---|
| GET | `/api/v1/home` |
| GET | `/api/v1/products` (filters, sort, paginate) |
| GET | `/api/v1/products/{id}` |
| GET | `/api/v1/categories` |
| GET | `/api/v1/categories/{id}/products` |
| GET | `/api/v1/search?q=` |
| GET | `/api/v1/settings/public` |
| POST | `/api/v1/cart` |
| GET | `/api/v1/cart` |
| PUT | `/api/v1/cart/{item}` |
| DELETE | `/api/v1/cart/{item}` |
| POST | `/api/v1/checkout` |
| GET | `/api/v1/orders/track/{token}` |

The cart endpoints identify the cart with the `X-Cart-Token` header.

**Customer endpoints:**

| Method | Path |
|---|---|
| POST | `/api/v1/auth/register` |
| POST | `/api/v1/auth/login` |
| POST | `/api/v1/auth/logout` |
| GET | `/api/v1/auth/me` |
| PUT | `/api/v1/profile` |
| GET | `/api/v1/my-orders` |
| GET | `/api/v1/my-orders/{id}` |
| GET | `/api/v1/my-orders/{id}/tracking` |
| GET | `/api/v1/addresses` |
| POST | `/api/v1/addresses` |
| PUT | `/api/v1/addresses/{id}` |
| DELETE | `/api/v1/addresses/{id}` |

**Requirements:** consistent JSON, correct status codes, validation errors, policies, pagination, Resources, rate limits, secure image URLs, transactions, and documentation (`docs/api/v1.md` plus a Postman collection). Admin functionality is never reachable through the API.

## P15. Database rules
- Foreign keys, indexes, decimal money, transactions.
- Snapshots for items, delivery fee and cost.
- Soft deletes where appropriate.
- Structured settings, unique order numbers.
- Unique keys that prevent duplicate payments and courier bookings.
- No order stored as a JSON blob.

## P16. Security and performance
- **Security:**
  - CSRF, auth, policies, permissions, Form Request validation, `$fillable`
  - Eloquent only (no raw SQL with user input), escaped Blade, file-upload validation (images: mimes jpg, png or webp, max 4MB)
  - rate limits (login, OTP, checkout, tracking), duplicate-submit protection, transactions
  - no secrets, traces or paths in responses
- **Performance:** eager loading, indexes, pagination, caching (settings, home sections), optimized images (webp conversions), and queued external calls.

## P17. UI/UX
- Two distinct designs: a premium storefront and a professional admin. Fully responsive.
- Nothing should look like a default Laravel CRUD app. See CLAUDE.md §10.

## P18. Required automated tests (all must pass)
1. A guest can browse products.
2. A guest can add to the cart.
3. A guest can check out without registering.
4. A customer can register and log in.
5. A customer sees only their own orders.
6. Disabled COD is rejected.
7. Disabled online payment is rejected.
8. The delivery fee is calculated correctly.
9. The admin can override the delivery fee.
10. Historical prices stay unchanged after a product update.
11. Discount math is correct.
12. Stock never goes negative.
13. A duplicate checkout submission creates only one order.
14. Invalid transitions are rejected.
15. Cancelling restores stock exactly once.
16. A return reverses finance figures.
17. A courier booking is never duplicated.
18. Payment verification happens server-side.
19. Profit calculations are correct.
20. The public API exposes no private data.
21. Unauthorized users cannot run admin operations.
22. Settings changes affect new orders only.
