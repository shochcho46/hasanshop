# Phase 08: Admin order management

**Before you start:** read `CLAUDE.md` (§3, §4, §7, §10 Admin), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P6, P7, P8, P9. It depends on phases 05–07 (use their services and partials; never duplicate their logic).

## Goal
A fast, simple order-processing screen. The owner should be able to confirm (adjusting the fee) → send to Steadfast → mark shipped or delivered → record payment, all from one page.

## Owned files
- `Modules/Order/app/Http/Controllers/Admin/**`, `Modules/Order/resources/views/admin/**`, `Modules/Order/routes/web.php` (the admin group), `Modules/Order/app/Http/Requests/Admin/**`, `Modules/Order/tests/Feature/Admin/**`
- Additive: the admin sidebar entries "Orders", "Courier" and "Payments"

## Tasks
1. **Order list** `admin/orders` (`orders.view`):
   - Status tabs with counts (All, Pending, Confirmed, Shipped, Delivered, Cancelled, Returned).
   - Search by order number, name or phone; filters for payment method, payment status and a date range (reuse `components/daterange`).
   - Columns: order number, customer name, mobile, amount, payment method, payment status badge, status badge, date, courier status.
   - A row dropdown with quick actions (View, Confirm, Print invoice).
   - Use eager loading (`withCount(items)`, shipment). Pagination of 25. Every filter is kept in the query string.
   - Bulk select → "Export CSV" (`orders.export`), streamed with `response()->streamDownload` and chunked.
2. **Order detail** `admin/orders/{order}`:
   - Header: order number, a status badge, and a big primary action that changes by status (Confirm / Mark shipped / Mark delivered), plus secondary actions (Cancel, Return).
   - Left column: items (image, name, unit price, qty, discount, line total), then totals (subtotal, discount, delivery fee, grand total, paid, outstanding).
   - Right column: the customer card (name, phone with a tel: link, address, a "registered customer" link), the payment card (method, status, a "Record payment" modal from phase 06), the courier card (`courier::admin.partials.order-panel` from phase 07), and the internal notes thread (add note).
   - A status timeline from `order_status_histories`, including fee changes, with the actor's name.
3. **Status actions** (`orders.update`; cancel and return need `orders.cancel`):
   - **Confirm** opens a modal with the delivery fee pre-filled with the current snapshot. Editing it shows the new total live (display only); the server recomputes. There is an optional note. It calls `OrderStateMachine` with `context.delivery_fee`.
   - **Ship** opens a modal with an optional note.
   - **Deliver** opens a modal. With COD it shows "Cash collected?" and an optional immediate payment record (calls `PaymentService::recordCollection`).
   - **Cancel** opens a confirm modal that warns "stock for N items will be restored" and requires a reason.
   - **Return** opens a confirm modal with a "Restock items" checkbox, explains the financial reversal, and requires a reason.
   - Only transitions in `allowedTransitions()` are shown. The server enforces this too, and an invalid transition gives a toastr error.
   - **Edit delivery fee** is a separate small action while the order is pending or confirmed.
   - Duplicate-submit guard: buttons disable on submit; the server relies on the state machine and row locks.
4. **Print views** (no admin chrome, print CSS, store logo and info from settings):
   - `admin/orders/{order}/invoice`: a clean A4 invoice with items, totals, the payment status and a QR/link to tracking (optional; plain text is OK).
   - `admin/orders/{order}/packing-slip`: items and quantities, the customer address, the order number in large type, and no prices.
   - Both have a print button and `@media print`.
5. **Dashboard widget data:** provide `OrderService::countsByStatus()` and `recent(10)` for phase 11.
6. **Policies:** an admin `OrderPolicy` is not needed beyond permissions. Make sure every route has the permission middleware.

## Tests (P18 #9, 14, 21)
- An admin with `orders.view` sees the list; one without it gets 403; a guest is redirected.
- Filters (status, phone search, date) return the right rows.
- Confirm with fee 120 (default 80) changes the grand_total and writes a history row with the old and new fee.
- An invalid transition from the UI (pending → delivered POST) is rejected with an error flash and no change.
- Cancel restores stock.
- Return with restock restores stock; return without restock does not.
- The CSV export returns `text/csv` with a header row.
- The invoice and packing slip return 200; the packing slip contains no prices.

## Done when
Tests pass, the whole flow works manually through the feature tests, and PROGRESS.md is updated.
