# Phase 13: QA, hardening and final acceptance

**Before you start:** read all of `CLAUDE.md`, `docs/ai/PROGRESS.md` (every phase report and open issue), and `docs/ai/SPEC.md` P16, P18 and the acceptance criteria. Run last, alone.

## Goal
Prove that the platform meets the owner's acceptance criteria. Fix what doesn't. Remove leftovers.

## Tasks
1. **Required-test audit:** go through the 22 tests in SPEC P18 and map each one to a concrete test method (file::method). Write any that are missing in `tests/Feature/Acceptance/`. Put the mapping table in PROGRESS.md.
2. **Full run:**
   - `composer dump-autoload`
   - `php artisan optimize:clear`
   - `php artisan test` (everything)
   - `php artisan route:list --except-vendor`: no errors and no duplicate URIs. Also write a test that asserts every `admin/*` route except login, OTP and password has `auth:admin` and a `permission:` middleware.
   - `npm install && npm run build`
   - `vendor/bin/pint` (format all files changed during the project; do not reformat vendor)
   - `php artisan migrate:fresh --seed` against a throwaway SQLite file (`DB_DATABASE=database/qa.sqlite`), then delete it.
3. **Security review:**
   - A grep for `dd(`, `dump(`, `var_dump`, hardcoded keys, `{!! !!}` on user data, raw `DB::statement` and `whereRaw` with interpolation, and `$guarded = []`.
   - Check that each Form Request has an `authorize()` that is correct.
   - Uploads are validated by MIME.
   - Secrets are encrypted at rest and never rendered.
   - `APP_DEBUG=false` gives a generic error page and API JSON.
   - CSRF is exempted only for the gateway and courier webhooks.
   - Every throttle is in place.
   - Session regenerates on login.
4. **Performance:**
   - Enable `Model::preventLazyLoading(! app()->isProduction())` in AppServiceProvider and fix any lazy-loading violations the tests reveal.
   - Check that the indexes exist on the filter columns.
   - Settings and home sections are cached.
5. **Cleanup:**
   - Remove the AdminLTE demo content and the old `layouts/sidebar.blade.php` demo links.
   - Remove the unused laravel/ui `auth/passwords` views only if no route uses them.
   - Delete the stub `index.blade.php` "Hello World" views and stub controllers that nothing routes to.
   - Make sure `README.md` is replaced with a real setup guide: requirements, `composer install`, `npm install`, `.env` keys, `php artisan migrate --seed`, `php artisan passport:keys`, `php artisan storage:link`, `php artisan queue:work`, the scheduler (`schedule:run` via Windows Task Scheduler or cron), the default admin login, where to enter the Steadfast and SSLCommerz credentials, and the webhook URLs.
6. **Owner walkthrough script:** write `docs/OWNER-GUIDE.md`, a plain-language guide with these sections:
   - adding a product
   - processing an order (confirm with a fee, Steadfast, ship, deliver, record cash)
   - handling cancels and returns
   - recording expenses
   - reading the profit report (with the definitions in plain words)
   - changing settings
7. **Final report** in PROGRESS.md:
   - every acceptance criterion with ✅/❌ and its evidence (a test name)
   - anything not achievable without credentials (Steadfast, SSLCommerz, SMS)
   - known limitations
   - next steps

## Done when
Every test passes, the build passes, and every acceptance criterion is ✅ or has an explicit, justified note.
