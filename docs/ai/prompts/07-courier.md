# Phase 07: Courier module (Steadfast)

**Before you start:** read `CLAUDE.md` (§7 Courier, §9), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P9. It depends on phase 05. Phase 06 runs **in parallel** and owns `Modules/Payment`; don't touch it.

## Goal
Steadfast booking, tracking and status sync, with strict idempotency, safe retries, and a manual fallback.

## Owned files
- `Modules/Courier/**`
- `modules_statuses.json` (the Courier line)
- Additive: the courier fields in the Setting module's Courier page (if they are missing)

## Steadfast API (official, base `https://portal.packzy.com/api/v1`)
| Item | Details |
|---|---|
| Headers | `Api-Key`, `Secret-Key`, `Content-Type: application/json` |
| `POST /create_order` | Body: `invoice` (unique), `recipient_name`, `recipient_phone` (11 digits), `recipient_address`, `cod_amount` (numeric), `note`. Response: `{status:200, message, consignment:{consignment_id, invoice, tracking_code, recipient_*, cod_amount, status:"in_review", note, created_at, updated_at}}` |
| `GET /status_by_cid/{consignment_id}` | Response: `{status:200, delivery_status:"..."}` |
| `GET /status_by_invoice/{invoice}`, `GET /status_by_trackingcode/{code}` | Same response shape |
| `GET /get_balance` | Used for the "Test connection" button |
| Delivery statuses | `pending`, `delivered_approval_pending`, `partial_delivered_approval_pending`, `cancelled_approval_pending`, `unknown_approval_pending`, `delivered`, `partial_delivered`, `cancelled`, `hold`, `in_review`, `unknown` |
| Webhook | Steadfast POSTs JSON to a configured callback URL with a Bearer token in the `Authorization` header. Fields: `consignment_id`, `invoice`, `status`, `cod_amount`, `updated_at`, `notification_type` (`delivery_status` or `tracking_update`), and for tracking updates also `tracking_message` |

Treat the schema defensively: unknown fields or statuses are stored and shown, never crash.

## Tasks
1. **Migration** (prefix `2026_12_16_000800_`), table `courier_shipments`:
   - id, order_id (FK), provider (string 30), consignment_id (nullable, indexed), tracking_code (nullable, indexed), invoice
   - status (`booking|booked|failed|manual|cancelled`), courier_status (string, nullable), cod_amount
   - request_payload, response_payload (json), last_error (text), attempts (unsigned tinyint)
   - booked_at, last_synced_at, delivered_at, timestamps
   - **unique(order_id, provider)**
   - Also `courier_status_logs` (shipment_id, status, message, payload json, source `api|webhook|manual`, created_at).
2. **Contract** `CourierProvider`:
   - `id()`, `label()`, `isEnabled()`, `isConfigured()`
   - `book(Order): BookingResult`, `status(CourierShipment): StatusResult`, `testConnection(): bool`
   - `CourierManager` resolves providers.
3. **`SteadfastClient`:**
   - Built on the Laravel `Http` client, with a timeout of 15s, retry(2, 500) for connection errors only, and `throw` handled.
   - Credentials come from `setting('courier.steadfast_*')`, decrypted. They are never logged; redact the headers in any stored request payload.
4. **`ShipmentService::book(Order, Admin, array $overrides = [])`:**
   - The order must be `confirmed` (or `shipped`, for re-sync only); otherwise 422.
   - In a transaction with the order row locked, `firstOrCreate` the shipment `(order_id, 'steadfast')`.
     - Existing status is `booked`/`manual`: return it with no API call (idempotent).
     - Existing status is `booking`, younger than 2 minutes: "in progress" (409).
     - Status `failed`: proceed with a retry and increment attempts.
   - Then call the API **outside** the DB lock but guarded by `Cache::lock("courier:order:{id}", 30)`.
   - On success, save consignment_id, tracking_code, the response, booked_at and status `booked`.
   - On error, set status `failed` and `last_error` to a friendly message.
   - The payload uses invoice = order_number, the recipient name, phone and address from the order snapshot, cod_amount = the order's outstanding amount for COD (0 if fully paid online), and the note from the delivery instructions plus the admin note override.
   - The admin can edit the name, phone, address and COD amount in the booking modal before sending (these are `overrides`, validated).
   - **The order is not marked delivered.** It moves to `shipped` only if the admin ticks "Mark as shipped" (calls `OrderStateMachine`).
5. **`ShipmentService::manual(Order, data)`** handles the API-unavailable fallback: the admin enters a consignment id and tracking code manually, with status `manual`.
6. **Status sync:**
   - `syncStatus(CourierShipment)`, a `SyncCourierStatusJob` (queued), and a scheduled command `courier:sync` every 30 minutes for shipments that are booked, not final, and updated more than 25 minutes ago. Each run writes `courier_status_logs`.
   - **Mapping** (`StatusMapper`):
     - `delivered` or `partial_delivered` → if the order is `shipped`, transition it to `delivered` with actor system and note "Steadfast: delivered". If it is still `confirmed`, first transition it to shipped, then delivered.
     - `cancelled` → the shipment is cancelled, the admin is notified (a database notification or flash on the next order view), and **no automatic order cancel** happens.
     - Anything else → store it only.
7. **Webhook** `POST /webhooks/steadfast` (`webhooks.steadfast`):
   - Verify the `Authorization: Bearer {courier.webhook_token}` with `hash_equals`.
   - Find the shipment by consignment_id or invoice, log the update, and apply the mapping.
   - Return `{status:"success"}` 200, or 401 for a bad token.
   - Throttle it, and exempt it from CSRF.
8. **Admin:**
   - A `admin/courier` page (`courier.view`): a shipments table with filters (status, courier_status, date), refresh-status, and a view-response modal (pretty JSON, secrets redacted).
   - A "Test connection" button on the Courier settings page (uses `get_balance`).
   - Expose partials for phase 08's order page:
     - `courier::admin.partials.order-panel`: the booking state, the "Send to Steadfast" button (disabled while booking), retry, refresh, the tracking link `https://steadfast.com.bd/t/{tracking_code}`, and manual entry.
     - The named routes `admin.courier.book`, `admin.courier.refresh`, `admin.courier.manual` and `admin.courier.retry`, guarded by `courier.book` and `courier.sync`.
9. If Steadfast is disabled or not configured, the button shows "Configure Steadfast in Settings" with a link, and manual entry is still available.

## Tests (P18 #17, using `Http::fake`)
- Booking a confirmed order stores the consignment, tracking code and response.
- Clicking book twice gives one API call and one shipment.
- A booking on a pending order is rejected.
- An API 500 gives status failed; a retry succeeds; attempts = 2.
- A booking does not set the order to delivered.
- The webhook with a bad token returns 401.
- A webhook `delivered` moves a shipped order to delivered and writes the history.
- A webhook `cancelled` does not cancel the order.
- Credentials never appear in the stored request_payload.
- Sync job mapping.

## Done when
Tests pass and PROGRESS.md documents the webhook URL the owner must set in the Steadfast panel, plus the required credentials.
