# Phase 00: Foundation fixes

**Before you start:** read `CLAUDE.md` (all of it), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P1 and P16. You work alone in this phase.

## Goal
Make the existing project sound, so that the e-commerce modules can be built on it. Fix every broken or insecure legacy piece without removing features.

## Owned files
| Area | Files |
|---|---|
| Composer, app bootstrap and config | `composer.json`/`composer.lock` (add only `propaganistas/laravel-phone`), `bootstrap/app.php`, `config/auth.php`, `config/app.php` (SMS keys via env), `config/passport.php` (publish), `.env.example` |
| Tests config | `phpunit.xml` |
| Core app code | `app/Models/{User,Admin}.php`, `app/ApiResponseTrait.php`, `app/Helper/helpers.php`, `app/Support/Money.php` (new), `app/Providers/AppServiceProvider.php` |
| Existing auth controllers | `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/Admin/AdminController.php` |
| Database | new migrations in `database/migrations/`, `database/seeders/*`, `database/factories/*` |
| Admin, User and Role modules | `Modules/Admin/routes/*`, `Modules/User/routes/*`, `Modules/Role/routes/*`, `Modules/Role/app/Http/Controllers/RoleController.php`, `Modules/User/app/Transformers/*`, `Modules/User/app/Http/Controllers/Api/UserAuthController.php` |
| Tests | `tests/*` |

## Tasks
1. Run `composer require propaganistas/laravel-phone`, and verify that `validationMobileNumber()` works for BD numbers (`01XXXXXXXXX`, `+8801…`).
2. **Spatie permissions:**
   - Add `HasRoles` to `Admin`, with `$guard_name = 'admin'`.
   - Add `$hidden` (password, otp, remember_token) and a `password => 'hashed'` cast to `Admin`.
   - Do **not** add `HasRoles` to `User`. Change `Gate::before` so it checks `method_exists($user,'hasRole') && $user->hasRole('SuperAdmin')`.
   - Register the Spatie aliases `role`, `permission` and `role_or_permission` in `bootstrap/app.php`.
3. **Routes:**
   - Remove the scaffold `Route::resource('admin')`, `Route::resource('user')` and stub `apiResource` lines (and the routes pointing at stub controllers) from the Admin, User and Role modules. They collide with real routes.
   - Keep `UserAuthController`'s routes. Move them under the `api/v1/auth` names they will need later, *only if* that does not break anything. Otherwise leave them for phase 12.
   - Make sure `php artisan route:list` shows no `admin/{admin}` or `user/{user}` route.
4. **bootstrap/app.php:**
   - Remove the duplicate `ApiJsonMiddleware` (keep it in the `api` group only) and the dead imports.
   - Replace the API exception rendering with a generic JSON handler that uses the response contract from `CLAUDE.md` §5. It covers 404/405/401/403/422/429/500, and it never includes file, line, trace or SQL unless `app.debug` is on and the environment is local.
5. **ApiResponseTrait:**
   - Change the keys to `success` (bool), `message`, `data`, `meta`, and `errors`.
   - Paginated resources put the pagination in `meta.pagination` (current_page, last_page, per_page, total).
   - Update `UserAuthController` to match, and fix `UserResource`'s `'phone '` key typo.
6. **Users table:**
   - Add a new migration that makes `users.email` nullable (unique stays).
   - Add `phone_verified_at` (nullable timestamp) and `status` (active by default) if they are missing, plus the OTP columns the helpers need (`otp`, `otp_expires_at`, `otp_attempts`, `otp_sent_count`, `otp_sent_date`).
   - Check the current columns first. Use portable schema changes; `->change()` is supported in Laravel 13 natively.
7. **Security fixes in `HomeController` and `Admin\AdminController` (OTP password reset):**
   - After the OTP is validated, store a one-time, short-lived reset token in the **session** (`password_reset.user_id`, `password_reset.expires`).
   - The `update password` endpoints must read the user from the session token, not from request `uuid`.
   - Check OTP expiry (`otp_expires_at`), clear the OTP after use, and limit attempts.
   - Rate-limit the OTP send and validate routes (`throttle:5,1`).
   - Remove the `dd()` in the Google callback (handle it properly or redirect with an error).
8. **helpers.php:**
   - Move the SMS API key and sender ID to `.env` (`SMS_API_KEY`, `SMS_SENDER_ID`, `SMS_API_URL`), read through `config('services.sms.*')`.
   - Fix `limitVerification()` to use the real columns and config.
   - Make `sendSms()` a no-op that logs when no key is configured.
   - Create `App\Jobs\SendSmsJob` (queued) if it is referenced.
   - Add `money($amount): string` (formats as `৳1,200`).
   - Keep every existing helper signature working.
9. **Money:** create `App\Support\Money`, immutable and backed by integer paisa:
   - `of(string|int $decimal)`, `zero()`, `add`, `subtract`, `multiply(int)`
   - `percentageOf(Money $base): int` (rounded half-up), `isZero`, `greaterThan`, `lessThan`, `equals`
   - `toDecimal(): string` ("1200.00"), `toPaisa(): int`, `format(): string`
   - Throw on float input.
   - Write unit tests for it.
10. **Passport:** publish its config if it is missing, and make sure `php artisan passport:keys` has been run (keys live in `storage/`; never print them). Set up a personal access client in a seeder or command that is idempotent, e.g. `php artisan passport:client --personal --no-interaction` in a `PassportSetupSeeder` that checks first. Verify the login API issues a token, using a test with `Passport::actingAs` or a real personal client in SQLite.
11. **RoleController:**
    - Fix the permission validation to `unique:permissions,name` (ignoring the current row on update), and make sure the guard_name `admin` is used for roles and permissions.
    - Protect the Role routes with `permission:roles.manage,admin`.
12. **Seeders:**
    - `PermissionSeeder` creates every permission in `CLAUDE.md` §4 (guard `admin`) plus the `SuperAdmin` and `Manager` roles (Manager gets everything except `roles.manage` and `settings.edit`).
    - `AdminSeeder` creates a SuperAdmin admin `admin@hasanshop.test` / password `password`, only if it does not exist.
    - Fix `DatabaseSeeder` (the factory user has no phone).
    - `UserFactory` must produce a unique BD phone.
    - Add `AdminFactory`.
13. **Tests:**
    - In `phpunit.xml`, enable `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`, and set `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array` and `MAIL_MAILER=array`.
    - Add a testsuite `Modules` with `<directory>Modules/*/tests/Feature</directory>` and `Modules/*/tests/Unit`.
    - Make every existing migration run on SQLite (fix anything MySQL-only).
    - The `tests/Feature/ExampleTest` home check must pass.
    - Add `tests/Feature/Foundation/*`:
      - the admin login page loads
      - a guest is redirected from `admin/dashboard`
      - an admin without a permission gets 403 on a Role route
      - a SuperAdmin passes
      - the API 404 JSON has no `file` or `line`
      - an OTP reset cannot change another user's password through `uuid`
14. Run `php artisan migrate` against **dev MySQL only if it is reachable** (a non-destructive `migrate`, never `fresh`). Otherwise note in PROGRESS that the owner must run it.

## Done when
- `php artisan test` passes.
- `php artisan route:list` is clean.
- `composer validate` is OK.
- PROGRESS.md has the phase 00 report. It lists every shared-file change and any legacy behaviour that changed, such as the response keys.
