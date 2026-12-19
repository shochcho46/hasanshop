# Phase 06: Payment module

**Before you start:** read `CLAUDE.md` (§6, §7 Payment, §9), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P7. It depends on phase 05. Phase 07 runs **in parallel** and owns `Modules/Courier`; don't touch it.

## Goal
Modular payment handling: COD with collections (partial and full), plus an online gateway architecture with a real SSLCommerz driver that verifies server-side. Nothing is fabricated.

## Owned files
- `Modules/Payment/**`
- `modules_statuses.json` (the Payment line)
- Additive: the Payment settings page fields in `Modules/Setting` (the gateway select and SSLCommerz credentials, if they are not already present)

## Tasks
1. **Migrations** (prefix `2026_12_16_000700_`):
   - `payments`: id, order_id (FK), method (cod|sslcommerz|…), amount (decimal 12,2), status (`pending|completed|failed|refunded`), paid_at (nullable, indexed), collected_by_admin_id (nullable), reference (nullable), note, timestamps.
   - `payment_transactions`: id, payment_id (FK), gateway, transaction_id (string 100, **unique**), val_id (nullable), status, amount, currency, request_payload (json), response_payload (json), verified_at, timestamps.
   - Do not log secrets in the payloads.
2. **Contract** `Contracts\PaymentGateway`:
   - `id(): string`, `label(): string`, `isConfigured(): bool`
   - `initiate(Order, Payment): RedirectResult|InlineResult`
   - `verify(array $callbackData): VerificationResult`, which must call the gateway's server-side validation API
   - `handleIpn(Request): VerificationResult`
3. **`PaymentGatewayManager`:** a registry of drivers. `available()` returns methods enabled by settings **and** configured. It implements `Modules\Order\Contracts\PaymentMethodResolver`; rebind it in `PaymentServiceProvider` so it replaces the phase-05 default.
4. **CashOnDelivery driver:** always configured; enabled by `checkout.cod_enabled`.
5. **`SslCommerzGateway`** (the real integration, per the official docs):
   - Sandbox `https://sandbox.sslcommerz.com`, live `https://securepay.sslcommerz.com`.
   - `POST /gwprocess/v4/api.php` with store_id, store_passwd, total_amount, currency BDT, tran_id (unique, e.g. `order_number-attempt`), success_url, fail_url, cancel_url, ipn_url, cus_name, cus_phone, cus_add1, shipping_method NO, product_name, product_category, product_profile general.
   - Redirect to `GatewayPageURL`.
   - **Verification:** `GET /validator/api/validationserverAPI.php?val_id=…&store_id=…&store_passwd=…&format=json`. Accept only when status is `VALID|VALIDATED`, the amount equals the order grand_total, the currency is BDT, and tran_id matches a pending transaction for that order. Mark it paid exactly once (the unique transaction_id plus a status check under a lock).
   - Routes: `payment/sslcommerz/{success,fail,cancel}` (POST from the gateway; exclude them from CSRF via `validateCsrfTokens(except:)`) and `webhooks/sslcommerz/ipn`.
   - Callbacks never trust the posted status; they always re-verify.
   - `isConfigured()` is true only when the store id and password settings are present.
6. **Checkout integration:** after `CheckoutService::place` returns an online order, redirect to `PaymentService::initiate`. The order stays `pending`, with payment_status `pending`. A failed or cancelled payment shows a retry page, and the customer may switch to COD if it is enabled.
7. **`PaymentService`:**
   - `recordCollection(Order, Money amount, Carbon date, Admin, ?note)` checks that the amount is > 0 and ≤ the outstanding balance, creates a completed payment, updates `orders.paid_amount` and `payment_status` (`partially_paid`/`paid`), and dispatches `PaymentRecorded`. All of it runs in a transaction with the order row locked.
   - `markRefunded(...)`
   - `outstanding(Order): Money`
   - On order cancel, mark pending payments as failed (a listener on `OrderStatusChanged`).
8. **Admin:**
   - A `payments` list page (`admin/payments`, `payments.view`) with filters (method, status, date) and totals.
   - A "Record payment" modal action that phase 08 embeds on the order page. Expose a route `admin.payments.collect` (POST, `payments.collect`) and a Blade partial `payment::admin.partials.collect-modal`.
9. **Settings:** make sure the Payment settings page has the gateway select (None / SSLCommerz), the store id, the store password (secret) and a sandbox toggle.

## Tests (P18 #6, 7, 18)
- `available()` hides COD when it is disabled.
- `available()` hides online when it is disabled **or** the gateway is not configured.
- Checkout with an unavailable method returns 422.
- SSLCommerz success callback with `Http::fake` validation returning INVALID: the order is not paid.
- A VALID response with the wrong amount: not paid.
- A VALID response with the correct amount: paid once; replaying the callback creates no duplicate transaction or payment.
- A forged POST to the success URL without a val_id is rejected.
- A COD partial collection gives partially_paid, then the full amount gives paid.
- Over-collection is rejected.
- Delivered status does not set paid.

## Done when
Tests pass and PROGRESS.md lists the credentials needed for live SSLCommerz testing.
