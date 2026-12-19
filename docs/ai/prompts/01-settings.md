# Phase 01: Setting module

**Before you start:** read `CLAUDE.md` (§2, §3, §4, §9, §11), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P7, P8, P12 (setting pages), P16. You work alone in this phase.

## Goal
Build a database-backed, cached, validated settings store and the admin settings UI. Every later phase reads business configuration from it.

## Owned files
- `Modules/Setting/**` (create it with `php artisan module:make Setting`)
- `modules_statuses.json` (add `"Setting": true`)
- Additive only:
  - `app/Helper/helpers.php`: add the `setting()` helper
  - `phpunit.xml`, if module suites need registering
  - `resources/views/layouts/adminsidebar.blade.php`: add a single "Settings" menu entry

## Tasks
1. Migration `2026_12_16_000100_create_settings_table`: `id, group(string 50), key(string 100), value(text nullable), type(string 20: string|bool|int|decimal|json|file|secret), is_encrypted(bool), timestamps`, with unique(group, key).
2. `Setting` model, plus `SettingService`:
   - `get(string "group.key", default)`, `set(group, key, value, type)`, `group(group): array`, `setMany(group, array)`, `forget`.
   - Casts values by type.
   - Encrypts secrets with `Crypt::encryptString`.
   - Caches everything under `settings.all` (`Cache::rememberForever`) and busts the cache on write.
   - The service is a singleton.
   - Add a helper `setting('delivery.default_fee', 80)` to `app/Helper/helpers.php` that resolves the service.
3. `SettingsSeeder` with the defaults for every key in `CLAUDE.md` §9:
   - `cod_enabled` = true, `online_payment_enabled` = false, `guest_checkout_enabled` = true
   - `delivery.default_fee` = 80, inside Dhaka = 70, outside Dhaka = 130, `location_based_enabled` = false, free threshold null
   - `inventory.enabled` = true, `low_stock_threshold` = 5, timezone `Asia/Dhaka`, currency symbol ৳
   - Hook it into `DatabaseSeeder`.
4. **Admin UI** (layout `layouts.app`, AdminLTE):
   - Pages: `admin/settings/{group}` for general | checkout | delivery | payment | courier | inventory | notification.
   - A left tab-nav across groups. One Form Request per group (`UpdateGeneralSettingsRequest`, …) with strict rules (fees `numeric|min:0|max:100000`, email, url, image `mimes:jpg,jpeg,png,webp,svg|max:2048` for the logo, `ico,png` for the favicon).
   - Uploaded logo and favicon go to the `public` disk under `settings/`, and their stored path becomes the value.
   - Secret fields render empty, with a "•••• saved" hint; an empty submission keeps the old value. Each secret also has a "Clear" checkbox.
   - Toggles use Bootstrap form-switch.
   - Saving shows a toastr success (`session message/alert-type`).
   - Routes are named `admin.settings.edit` / `admin.settings.update` with `{group}` constrained to the list, middleware `auth:admin` plus `permission:settings.view,admin` (GET) and `permission:settings.edit,admin` (PUT).
5. Public settings accessor `SettingService::publicSettings()`. It returns only safe keys: store name, logo URL, phone, email, address, social links, currency, hero texts, the checkout flags, the delivery fee rules, and the *available* payment methods (computed later by Payment; for now, expose the `cod_enabled` and `online_payment_enabled` flags). It never returns secrets.
6. Apply the timezone setting at boot (in the provider, wrapped in try/catch so it is safe when the table does not exist yet).
7. Site-status maintenance: when `general.site_status = maintenance`, storefront routes (the `shop.*` group, added later) show a maintenance page. Provide the middleware `Modules\Setting\Http\Middleware\StorefrontOpen` and register it under the alias `storefront.open`. Admin routes are unaffected.

## Tests (Modules/Setting/tests)
- Unit:
  - the service casts bool, int and decimal
  - secrets are encrypted at rest (the raw DB value ≠ plaintext)
  - the cache is busted on set
- Feature:
  - an admin with `settings.edit` updates the delivery settings
  - an admin without it gets 403
  - a guest is redirected to the admin login
  - an empty secret keeps the old value
  - invalid data returns validation errors
  - `publicSettings()` contains no secret keys

## Done when
All tests pass, the routes are listed, and PROGRESS.md is updated (including the `setting()` helper signature for later phases).
