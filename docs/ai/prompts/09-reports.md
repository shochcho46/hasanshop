# Phase 09: Report module + Expenses

**Before you start:** read `CLAUDE.md` §8 (**financial definitions: follow them exactly**), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P11. It depends on phases 05–08.

## Goal
Accurate, owner-friendly financial reporting. The owner must be able to see what was sold, what money actually came in, what is still outstanding, the costs, and the true profit.

## Owned files
- `Modules/Report/**`
- `modules_statuses.json` (the Report line)
- Additive: the sidebar entries "Expenses" and "Reports"

## Tasks
1. **Migrations** (prefix `2026_12_16_000900_`):
   - `expense_categories`: id, name, slug, is_delivery_expense (bool), is_active, timestamps.
   - `expenses`: id, expense_category_id (FK restrict), title, amount (decimal 12,2), expense_date (date, indexed), description, created_by_admin_id, timestamps, softDeletes. The attachment uses the media collection `attachment` (pdf, jpg, png, webp, max 5MB).
   - Seed the categories Packaging, Marketing, Office, Courier (`is_delivery_expense = true`) and Other.
2. **Expenses admin:**
   - CRUD with a simple form, a list with filters (category, date range, search) and a period total in the footer. Permissions `expenses.*`.
   - Category management sits inline on the same page: a small modal to add or rename, and categories with expenses cannot be deleted.
3. **`ReportService`.** All metrics are SQL aggregates (`selectRaw` with `SUM`/`COUNT` and no user input interpolated). Inputs are a `DateRange` (from and to, with the store timezone applied). Methods:
   - `summary(range)` returns every metric in CLAUDE §8: order counts by status, total sales, collected, outstanding COD, product revenue, product cost, gross profit, delivery income, delivery expense, other expenses, net profit and total discounts. **Returns:** handle the reversal rule exactly as documented, and add a `returns_reversal` line showing the reversed revenue and cost.
   - `salesSeries(range, granularity: day|week|month|year)` gives the order count, sales, revenue and profit per bucket. Group in PHP over a DB-aggregated per-day query, so it is portable between SQLite and MySQL; or use driver-specific date expressions behind one helper `DateBucket::expr($driver, $granularity)`.
   - `byProduct(range)`: qty sold, revenue, cost, profit and margin %, ordered by revenue.
   - `byCategory(range)`: the same per category (category name snapshot via product → category; deleted products are grouped as "Unknown").
   - `paymentCollections(range)`: by method and by day.
   - `outstanding()`: the delivered, unpaid or partially paid orders, listed with the outstanding amount.
   - `deliveryExpense(range)`: delivery expenses vs delivery income.
   - `statusReport(range)`: counts and value by status.
4. **Reports UI** `admin/reports` (`reports.view`):
   - A tab per report, with period presets (Today, This week, This month, This year, Custom).
   - Cards plus ApexCharts (sales vs profit line, status donut, category bar).
   - Tables use `money()`.
   - Every report has an "Export CSV" button (`reports.export`) that uses `CsvExporter`, streamed and with a UTF-8 BOM so Excel shows ৳ correctly.
   - A clear "How these numbers are calculated" info popover per card, quoting the plain-English definitions.
5. **Dashboard API for phase 11:**
   - `ReportService::dashboard(range = this month)` returns the cards from SPEC P11.1 plus a 30-day sales/profit series and the top 5 products.
   - Cache it for 5 minutes, keyed by range, and bust it on the `OrderStatusChanged` and `PaymentRecorded` events and on expense saves.

## Tests (P18 #16, 19)
Build a deterministic fixture: three products with known cost and selling prices, then these orders:
- A: delivered, COD, fully collected
- B: delivered, COD, unpaid
- C: cancelled
- D: delivered then returned (in the same period)
- E: pending
- plus expenses: courier 100, marketing 500

Assert exact values for:
- product revenue, product cost and gross profit
- delivery income, delivery expense and net profit
- collected and outstanding COD
- total sales, which excludes the cancelled order

Also assert:
- a return in a later month posts a negative reversal in that month
- changing a product's cost price after the fact does not change the report
- the by-product and by-category sums equal the summary revenue
- the CSV export has the correct headers
- permissions are enforced

## Done when
Tests pass with exact decimals and PROGRESS.md documents the metric definitions as implemented.
