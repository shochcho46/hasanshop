# Phase 03: Customer accounts (extend the User module)

**Before you start:** read `CLAUDE.md` (§1–§5, §11), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P3, P13. Phase 02 runs **in parallel**; do not touch the Category or Product modules or the admin sidebar until the end, and even then only additively and after re-reading the file.

## Goal
Optional customer accounts: register, login, logout, profile, addresses, password change and recovery. Reuse the existing `web` guard, the `User` model and the existing login and register routes. Do not build a second auth system.

## Owned files
- `Modules/User/**`
- `app/Models/User.php`: additive only (relations, fillable)
- `app/Http/Controllers/HomeController.php`: customer auth methods only
- `resources/views/auth/{login,register,forgetpass,userotp,passconfirm}.blade.php`
- new migrations with prefix `2026_12_16_000400_`

## Tasks
1. **Migration `customer_addresses`:** id, user_id (FK cascade), label (Home/Office), recipient_name, phone, address_line (text), area (nullable), city (nullable), zone (`inside_dhaka|outside_dhaka`, nullable), is_default (bool), timestamps.
2. **Model and service:**
   - `CustomerAddress` model and `AddressService`, with at most one default per user and an `ensureOwnership` guard.
   - Add `addresses()` and `orders()` (a relation to `Modules\Order\Models\Order`, guarded by `class_exists`) to `User`.
3. **Registration:** the existing `/register` flow becomes name, mobile and password, with an optional email.
   - Validate the BD mobile with `validationMobileNumber` and require it to be unique.
   - Honour `setting('checkout.registration_enabled', true)`; when that is false, registration returns 404 or redirects with a message.
   - Normalise the phone to `01XXXXXXXXX` (11 digits) everywhere, in a `PhoneNormalizer` helper in User. Expose it for checkout to reuse.
4. **Login:** by mobile or email plus password. Throttle at 5 per minute.
   - When the cart module exists later, it hooks the `Login` event; for now, dispatch nothing extra.
   - Logout invalidates the session.
5. **Account area** (`/account/*`, middleware `web`, `auth`, names `account.*`). Controllers live in `Modules/User/app/Http/Controllers/Account/`.
   - Pages: dashboard overview, profile (name, email, phone is read-only unless re-verified), addresses (CRUD), change password (current + new + confirm), and orders (list and detail).
   - The orders pages render "no orders yet" if the Order module is missing; phase 05/08 fills them in.
   - Use a temporary simple layout `user::layouts.account`. Phase 11 restyles it, and phase 10 provides the storefront chrome, so keep the markup semantic and component-based.
   - The existing `user.dashboard` route keeps working (redirect it to `account.dashboard`).
6. **Password recovery:** the existing OTP-by-SMS flow, as hardened in phase 00. Verify it end to end.
7. **Phone verification + guest order claim (`GuestOrderClaimService`):**
   - The customer requests an OTP to their own phone and enters it, which sets `phone_verified_at`.
   - Only then can `claimGuestOrders(User)` attach orders where `customer_id IS NULL` and `customer_phone = user.phone`.
   - Write it against an interface `Modules\User\Contracts\ClaimableOrders`, so the Order module implements the query later, with a null implementation until then.
   - **Never** attach orders on registration without verification.
8. **Admin customers list** (`admin/customers`, permission `customers.view`):
   - Search by name, phone or email; order count and total spent (once Order exists, via `withCount`/`withSum`, guarded); a detail page.
   - Additive sidebar entry "Customers".
9. **Policies:** `CustomerAddressPolicy` (owner only).

## Tests
- A customer can register (mobile and password only) and log in.
- Registration is disabled by the setting (if the Setting module exists; otherwise skip with `markTestSkipped`).
- Duplicate mobile numbers are rejected.
- Address CRUD works, and user A cannot edit user B's address (403/404).
- Password change requires the current password.
- Guest order claim requires a verified phone (unit test with a fake `ClaimableOrders`).
- `customers.view` is enforced.

## Done when
Tests pass, the legacy routes `login`, `registration` and `user.dashboard` still work, and PROGRESS.md is updated.
