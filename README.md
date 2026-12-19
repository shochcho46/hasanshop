# HasanShop

A Bangladesh-focused online shop built on Laravel 13: a cinematic storefront ("Aurora Bazaar"), cash-on-delivery and SSLCommerz checkout, Steadfast courier booking, stock control, expenses and true-profit reports, a REST API for a mobile app, and an AdminLTE-based admin panel.

- **Shop owner?** Read [docs/OWNER-GUIDE.md](docs/OWNER-GUIDE.md). It explains everyday work in plain language.
- **Developer or AI agent?** Read [CLAUDE.md](CLAUDE.md) first, then [docs/ai/PROGRESS.md](docs/ai/PROGRESS.md).
- **Mobile app developer?** See [docs/api/v1.md](docs/api/v1.md) and the Postman collection in `docs/api/`.

---

## 1. Requirements

| Software | Version | Notes |
|---|---|---|
| PHP | 8.3 or newer (composer is pinned to resolve for PHP 8.3 — Hostinger compatible) | extensions: bcmath, intl, gd, sodium, pdo_mysql, openssl, mbstring, fileinfo, zip |
| Composer | 2.x | |
| Node.js | 22 (npm 10) | only to build the storefront assets |
| MySQL / MariaDB | MySQL 8 or MariaDB 10.6+ | the tests use SQLite in memory (pdo_sqlite) |
| Web server | Laragon, Apache or Nginx | the document root must be `public/` |

## 2. Install

```bash
composer install
npm install
npm run build                 # builds the storefront CSS/JS into public/build

cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate      # REQUIRED: sessions and encrypted settings need APP_KEY
```

Create an empty MySQL database (for example `hasanshop`), then fill in `.env` (see section 3) and run:

```bash
php artisan migrate --seed    # tables + permissions, roles, the default admin, Passport client, default settings
php artisan passport:keys     # the API's OAuth keys (stored in storage/, never commit them)
php artisan storage:link      # makes uploaded images (products, logo) publicly visible
```

### Media storage (S3)
Product, category and logo images are stored by the media library on the disk named by `MEDIA_DISK`. It is normally `s3`: an S3-compatible bucket, Contabo Object Storage today. Set `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL` and `AWS_USE_PATH_STYLE_ENDPOINT=true` in `.env`.
- The S3 driver needs `league/flysystem-aws-s3-v3` and `aws/aws-sdk-php`. Both are in `composer.json`, so `composer install` installs them on local and live.
- Uploads are public-readable: see `'visibility' => 'public'` on the `s3` disk in `config/filesystems.php`.
- Use `MEDIA_DISK=public` (and `php artisan storage:link`) only for a machine without a bucket.
- To move existing images between disks: `php artisan media:move-disk public s3`. Add `--dry-run` to preview, or `--delete-source` to remove the local copies afterwards.

Showcase demo catalog (2 categories × 5 products with real photos, stored on `MEDIA_DISK`):
`php artisan db:seed --class="Modules\Product\Database\Seeders\ShowcaseCatalogSeeder"`, then `php artisan queue:work --stop-when-empty` to generate the image sizes.

Optional demo products (6 categories, 24 products), handy on a test copy:

```bash
php artisan db:seed --class="Modules\Product\Database\Seeders\CatalogSeeder"
```

> Never run `php artisan migrate:fresh` on a live database: it deletes everything.

## 3. `.env` keys

| Key | What to put |
|---|---|
| `APP_NAME` | Shop name (the storefront shows the name from **Settings → General** instead) |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` on the live site. With `false`, visitors see a friendly error page and the API returns `{"success":false,"message":"Server error..."}` without technical details |
| `APP_URL` | The full site URL, e.g. `https://hasanshop.com.bd` (used in links, image URLs and webhooks) |
| `APP_KEY` | Created by `php artisan key:generate`. **Back it up.** If it changes, the saved Steadfast and SSLCommerz keys can no longer be decrypted and must be entered again |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection |
| `QUEUE_CONNECTION` | `database` (default). Run a queue worker (section 4) |
| `CACHE_STORE`, `SESSION_DRIVER` | `database` (default) or `file` |
| `MAIL_*` | SMTP for the "new order" email to the admin and password-reset mail |
| `SMS_API_KEY`, `SMS_SENDER_ID`, `SMS_API_URL` | Bulk-SMS gateway for OTP codes and order SMS. Empty = SMS is off (messages are only logged) |
| `OTP_EXPIRE_MINUTES`, `OTP_MAX_ATTEMPTS`, `OTP_MAX_PER_DAY`, `PASSWORD_RESET_WINDOW_MINUTES` | Optional OTP limits (sensible defaults apply) |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URL` | Optional Google sign-in for customers. Empty = the button says "not configured" |

**Steadfast and SSLCommerz credentials are NOT in `.env`.** They are entered in the admin panel (section 6) and stored encrypted in the database.

## 4. Background work: queue worker and scheduler

Some jobs run in the background: SMS sending, the admin "new order" email, Steadfast status syncing, and image resizing (webp thumbnails). Keep a queue worker running:

```bash
php artisan queue:work --tries=3 --timeout=90
```

On Linux use Supervisor (or systemd) to keep it alive. On Windows/Laragon run it in a terminal that stays open, or as a Task Scheduler task "At startup".

The scheduler must run **every minute**:

| Task | When |
|---|---|
| `courier:sync` (refresh Steadfast statuses) | every 30 minutes |
| `cart:prune` (delete abandoned guest carts) | daily at 03:30 |

- **Linux (cron):** `* * * * * cd /path/to/hasanshop && php artisan schedule:run >> /dev/null 2>&1`
- **Windows (Task Scheduler):** create a task that runs every 1 minute, indefinitely:
  - Program: `C:\laragon\bin\php\php-8.3\php.exe` (your PHP path)
  - Arguments: `artisan schedule:run`
  - Start in: `J:\softwareSetup\laragon\www\hasanshop` (your project folder)

Check with `php artisan schedule:list`.

## 5. Default admin login

| | |
|---|---|
| URL | `https://your-site/admin/login` |
| Email | `admin@hasanshop.test` |
| Password | `password` |

**Change this password immediately** (Users & Permissions → Admins → Edit). The account has the `SuperAdmin` role (everything allowed). Create other staff with the `Manager` role or a custom role.

## 6. Steadfast Courier and SSLCommerz

Both are configured in the admin panel by an admin with `settings.edit`:

| Service | Where | What to enter |
|---|---|---|
| Steadfast | **Settings → Courier** | Enable, API key, secret key (from the Steadfast merchant panel → API), base URL (default `https://portal.packzy.com/api/v1`), pickup name/phone/address, a webhook token you invent. Use **Test connection** to check the keys (it shows your Steadfast balance) |
| SSLCommerz | **Settings → Payment** | Gateway `sslcommerz`, store ID, store password, sandbox on/off. Then turn on **online payment** in **Settings → Checkout** |
| Cash on delivery | **Settings → Checkout** | COD on/off |

Saved keys are encrypted and never shown again (the form shows "•••• saved"; leave the field empty to keep the old value).

### Webhook and callback URLs

| Provider | URL | Where to set it |
|---|---|---|
| Steadfast status webhook | `POST {APP_URL}/webhooks/steadfast` with header `Authorization: Bearer <webhook token>` | Steadfast panel → API → Webhook. The token must match **Settings → Courier → Webhook token**. The Courier settings page shows the exact URL |
| SSLCommerz IPN | `POST {APP_URL}/webhooks/sslcommerz/ipn` | SSLCommerz merchant panel → IPN settings |
| SSLCommerz success / fail / cancel | `{APP_URL}/payment/sslcommerz/success`, `/fail`, `/cancel` | Sent automatically with each payment session; nothing to set |

A payment is marked paid only after the server validates it with SSLCommerz. Webhooks are rate-limited and skip CSRF (they are called by the providers, not by browsers); everything else is CSRF-protected.

## 7. Mobile API

`/api/v1/...` uses Laravel Passport (`Authorization: Bearer <token>`). Run `php artisan passport:keys` once per server. Full reference: [docs/api/v1.md](docs/api/v1.md); Postman collection: `docs/api/hasanshop-v1.postman_collection.json`.

## 8. Going live checklist

1. `APP_ENV=production`, `APP_DEBUG=false`, correct `APP_URL`, HTTPS on.
2. `php artisan key:generate` done once (and backed up), `php artisan passport:keys` done.
3. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
4. `php artisan migrate --force` (never `migrate:fresh`), `php artisan storage:link`. Check that `MEDIA_DISK=s3` and the `AWS_*` keys are set.
5. `php artisan optimize` (caches config, routes and views; run `php artisan optimize:clear` after changing `.env`).
6. Queue worker and scheduler running (section 4).
7. Default admin password changed; Steadfast, SSLCommerz and SMS credentials entered and tested.
8. `storage/` and `bootstrap/cache/` writable by the web server.

## 9. Development

```bash
php artisan test                         # whole suite (SQLite in memory; no external calls)
php artisan test tests/Feature/Acceptance
php artisan route:list --except-vendor
vendor/bin/pint --dirty                  # code style
npm run dev                              # Vite dev server for storefront assets
```

Code is organised as Laravel modules in `Modules/` (Setting, Category, Product, Cart, Order, Payment, Courier, Report, Storefront, User, Admin, Role). See [CLAUDE.md](CLAUDE.md) for the architecture, money rules and business rules.
