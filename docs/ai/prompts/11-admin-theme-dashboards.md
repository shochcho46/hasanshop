# Phase 11: Admin theme + admin dashboard + customer dashboard

**Before you start:** read `CLAUDE.md` §4 and §10 (Admin), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P11.1, P12, P13, P17. It depends on phases 01–09. Phase 10 runs **in parallel** and owns the storefront; don't touch it.

## Goal
Make the admin feel like a modern commercial e-commerce back office (still AdminLTE 4 underneath), and give customers a clean account dashboard.

## Owned files
- `public/css/admin-theme.css` (new)
- `resources/views/layouts/{app,css,js,header,adminsidebar,sidebar,footer}.blade.php` (restyle; keep the stacks `custome-css`/`custome-js` and every include working)
- `resources/views/admin/dashboard.blade.php`, `app/Http/Controllers/Admin/AdminController.php` (dashboard method only)
- `resources/views/components/admin/**`
- `Modules/User/resources/views/account/**` and `Modules/User/resources/views/layouts/account.blade.php`
- `resources/views/auth/admin/*` (the admin login visuals only)

## Tasks
1. **Admin theme** (`admin-theme.css`, loaded after `adminlte.css`):
   - Inter font, primary indigo `#4F46E5` and accent teal, a refined dark sidebar with active-state pills, a compact top bar showing the store name and logo from settings, 14px card radius with soft shadows, `table-sm` tables with a sticky header and zebra hover, form controls at 40px height, status badge colours per enum, and polished toastr.
   - It must fully work on mobile: the sidebar collapses to an off-canvas menu and tables scroll horizontally inside cards.
2. **Sidebar** (`adminsidebar.blade.php`): rebuild it with exactly these items, each gated by `@can`, with active states by route name, and with the AdminLTE demo links and broken image paths removed:
   1. Dashboard
   2. Products
   3. Categories
   4. Inventory
   5. Orders (a pending count badge)
   6. Customers
   7. Courier
   8. Payments
   9. Expenses
   10. Reports
   11. Settings (a sub-menu per group)
   12. Users & Permissions (Roles, Permissions, Admins)
   - Only link routes that exist: use `Route::has()` guards.
3. **Admin users management (small, if it is missing):** a list of admins, create, assign a role, activate/deactivate (`roles.manage`), inside the Role module's views and controller. Keep it minimal and only add to the module.
4. **Admin dashboard** (`admin.dashboard`, `dashboard.view`):
   - A period switcher (Today, 7 days, This month, This year).
   - **Cards**, laid out in rows: **Orders** (total, pending, confirmed, shipped, delivered, cancelled), **Money** (total sales, collected, outstanding COD, discounts), **Profit** (product cost, delivery income, gross profit, net profit). Each card has an icon, the value via `money()` and a tooltip with its definition.
   - **Charts (ApexCharts, already on CDN):** a sales vs profit area chart over 30 days, an order status donut, and the top products bar.
   - **"Needs attention" panel:** pending orders (with a quick confirm link), low-stock products, failed courier bookings, and outstanding COD older than 7 days.
   - **Recent orders table.**
   - **Data:** `ReportService::dashboard()` and `OrderService` helpers. **No queries in the Blade.**
   - **Empty-state friendly** on a fresh install.
5. **Shared admin components:** finish `<x-admin.stat-card>`, `<x-admin.status-badge :status>`, `<x-admin.empty-state>`, `<x-admin.confirm-modal>`, `<x-admin.page-header title actions>` and `<x-admin.filter-bar>`, and apply them consistently across the module admin views. Only class or markup tweaks are allowed in other modules' views; no logic changes.
6. **Loading indicators:** forms disable their submit button and show a spinner on submit (global JS in `layouts/js.blade.php`).
7. **Customer dashboard** (`account.*`):
   - A clean layout that shares the storefront's tokens: Inter, the aurora accent, and a light theme.
   - Desktop has a left nav and mobile has top tabs. The pages are overview (latest order status, counts, saved address), profile, orders (cards with a status timeline), order detail (items, totals, tracking, courier link), addresses, and password.
   - If phase 10's `storefront::layouts.shop` exists, extend it. Otherwise use a standalone layout that phase 13 will unify.
8. **Admin login page:** a branded, centred card with the logo from settings.

## Tests
- The dashboard returns 200 for an admin with `dashboard.view` and 403 without it.
- The dashboard numbers equal the `ReportService::dashboard()` values (assert a couple of them).
- Sidebar items are hidden without their permissions: an admin with only `orders.view` sees Orders but not Reports.
- Account pages return 200 for the owner; another customer's order detail returns 403/404.
- The admin login page renders.

## Done when
Tests pass, no AdminLTE demo leftovers remain in the layouts, and PROGRESS.md is updated.
