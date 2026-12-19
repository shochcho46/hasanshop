# Phase 12: REST API v1 (mobile app)

**Before you start:** read `CLAUDE.md` §1 (Passport), §3, §5, `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P14, P16. It depends on all the domain phases. **Reuse the services; there is no business logic in API controllers.**

## Goal
A complete, versioned, documented JSON API, so an Android or iOS app can do every customer shopping operation without Blade.

## Owned files
- `Modules/*/app/Http/Controllers/Api/V1/**`, `Modules/*/app/Transformers/**`, `Modules/*/routes/api.php`
- `Modules/*/app/Http/Requests/Api/**`, `Modules/*/tests/Feature/Api/**`
- `app/Providers/AppServiceProvider.php` (rate limiters only)
- `docs/api/v1.md`, `docs/api/hasanshop-v1.postman_collection.json`

## Auth
Passport, guard `api`.
- `POST /api/v1/auth/register` (name, phone, password, optional email; honours the registration setting) returns `{user, token, token_type:"Bearer"}`.
- `POST /api/v1/auth/login` (phone or email plus password, `throttle:login`) returns a token via `createToken('mobile')->accessToken`.
- `POST /api/v1/auth/logout` revokes the current token.
- `GET /api/v1/auth/me`.
- Optional extras: `POST /api/v1/auth/otp/send` and `/auth/otp/verify` (phone verification, which also claims guest orders) and `/auth/password/forgot` / `/reset`, built on the hardened OTP services.
- Migrate the legacy `v1/user/login`, `v1/user/auth/logout` and `v1/user/full/detail` routes so they keep working: alias them to the new controllers and mark them deprecated in the docs.

## Endpoints (all names `api.v1.*`)

**Public** (`throttle:api`, 60/min):

| Method | Path | Notes |
|---|---|---|
| GET | `home` | banners/hero, categories, featured, latest, best sellers, discounted |
| GET | `products` | `category_id`, `q`, `sort`, `min_price`, `max_price`, `page`, `per_page` ≤ 50 |
| GET | `products/{id}` | by id or slug |
| GET | `categories` | |
| GET | `categories/{id}/products` | |
| GET | `search` | `q` required, min 2 |
| GET | `settings/public` | store info, delivery fee rules and zones, available payment methods, flags; never secrets |
| GET | `delivery/quote` | `items_total`, `zone` (helps the app's live summary) |
| POST | `cart` | add item |
| GET | `cart` | |
| PUT | `cart/{item}` | |
| DELETE | `cart/{item}` | |
| POST | `checkout` | `throttle:checkout` 10/min; `Idempotency-Key` header **or** body `idempotency_key` required; name, phone, address, zone, payment_method, note |
| GET | `orders/track/{token}` | `throttle:tracking` |

- The cart endpoints use the `X-Cart-Token` header. The response always includes `cart_token`. A bearer token, when present, binds the cart to the user.
- `POST checkout` returns 201 with order_number, subtotal, discount, delivery_fee, total, payment_method, payment_status, status and tracking_token/tracking_url. For online payments it also returns `payment.redirect_url` (the app opens a WebView). A duplicate key returns 200 with the same order.
- `GET orders/track/{token}` returns status, the timeline, items, totals, a masked phone and the courier tracking.

**Customer** (`auth:api`):

| Method | Path | Notes |
|---|---|---|
| PUT | `profile` | |
| PUT | `profile/password` | |
| GET | `my-orders` | paginated |
| GET | `my-orders/{id}` | policy: owner only, else 404 |
| GET | `my-orders/{id}/tracking` | |
| GET, POST | `addresses` | |
| PUT, DELETE | `addresses/{id}` | |

## Requirements
- Use the `ApiResponseTrait` envelope. Pagination goes in `meta.pagination`. Validation errors return 422 with `errors`.
- Unauthenticated requests get 401 JSON (no redirect). Forbidden gets 403. A missing record gets 404 with a generic message.
- **Resources:**
  - `ProductResource` and `ProductDetailResource`: prices as decimal strings plus `discount_percentage` as an int; image URLs are absolute and come from conversions.
  - `CategoryResource`, `CartResource`, `OrderResource`, `OrderItemResource`, `OrderTrackingResource`, `AddressResource`, `UserResource`.
  - **No** cost_price, internal notes, admin ids, IPs, or courier raw payloads in any API resource.
- Rate limiters `api`, `login`, `checkout` and `tracking` are defined in `AppServiceProvider::boot`.
- No admin endpoint is under `/api`. Assert this in a test that scans `Route::getRoutes()` for `api/*` routes using the `auth:admin` or `permission` middleware.
- **Docs:**
  - `docs/api/v1.md` lists every endpoint with method, auth, parameters, an example request and response, error shapes, and the cart-token and idempotency flows.
  - A Postman collection (v2.1) with `{{base_url}}`, `{{token}}` and `{{cart_token}}` variables and test scripts that capture the tokens. If the Postman CLI is available, validate it by running it against `php artisan serve`, but only if the dev DB is available; otherwise just validate the JSON.

## Tests (P18 #1, 2, 3, 4, 5, 13, 20)
- Guest API flow: home, then products, add to cart, view the cart, checkout, and track by token. Assert the response shapes.
- Register, then log in, me and logout (with Passport set up in the test via `Passport::actingAs`, or a personal access client created in setUp).
- `my-orders` shows only the user's orders; another user's order returns 404.
- Duplicate checkout with the same Idempotency-Key gives one order.
- The public product resource has no `cost_price`; the tracking resource masks the phone and has no full address.
- Unauthenticated `my-orders` returns 401 JSON.
- The rate limit on checkout returns 429 after the limit.
- No admin routes are under `api/`.

## Done when
Tests pass, the docs and collection exist, and PROGRESS.md is updated.
