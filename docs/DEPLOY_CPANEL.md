# Deploying to cPanel

How to put the platform (Laravel API + admin panel, Pet Hub site, Matrimonial site) on a cPanel shared or reseller host, and what will break if it is skipped. Docker is not used on cPanel; everything below is manual.

For the ordered step-by-step checklist (first deployment, updates, troubleshooting), follow [`.claude/skills/cpanel-deploy/SKILL.md`](../.claude/skills/cpanel-deploy/SKILL.md). In Claude Code it also runs as `/cpanel-deploy`.

Example addresses (replace with the real domain):

| Address | Serves | cPanel document root |
|---|---|---|
| `https://api.example.com` | Laravel API and admin panel (`/admin`) | `/home/USER/platform/public` |
| `https://example.com` (or `pet.` subdomain) | Pet Hub customer site | `/home/USER/public_html` (contents of `frontend/petmart/dist`) |
| `https://matrimonial.example.com` | Matrimonial customer site | `/home/USER/matrimonial.example.com` (contents of `frontend/matrimony/dist`) |

Keep the Laravel code **outside** `public_html` (for example `/home/USER/platform`). Only its `public/` folder may be web-reachable; `.env`, `storage/` (NID scans, payment screenshots) and `vendor/` must not be.

---

## 1. Must fix before going live

| # | Issue | Why it matters | What to do |
|---|---|---|---|
| 1 | **No SMS gateway.** `LogSmsSender` is still bound; codes go to the log file. | Nobody can log in to Matrimonial (OTP only) and Pet Hub "forgot password" does not work. | Integrate a Bangladesh SMS provider behind `App\Services\Sms\SmsSender` and bind it in production. |
| 2 | **Cron job for the scheduler.** | Without it subscriptions never expire, expiry reminders are never sent, old listings and expired tokens are never cleaned. | Add the cron in step 6. |
| 3 | **Plan prices and payment numbers are test values.** | bKash, Nagad and Rocket are active with the seeded number `01641959086`; plan prices and profile-view quotas are examples. | In admin → Matrimonial → Plans & payment methods: set real prices, quotas and numbers; turn off unused methods. |
| 4 | **Terms and privacy pages are drafts.** | Legal exposure (personal data, NID). | Have a lawyer write them; set `MATRIMONY_TERMS_VERSION` in `.env` when they change, so members accept the new version. |
| 5 | **Development-only settings.** | `OTP_FIXED_CODE` with `APP_ENV=local` lets anyone log in; `APP_DEBUG=true` leaks secrets in error pages. | Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, no `OTP_FIXED_CODE`. |
| 6 | **Demo data.** | Fake members and payments. | Do not copy the development database. `MatrimonyDemoSeeder` and the Pet Hub demo accounts skip themselves when `APP_ENV=production`. |

## 2. Hosting requirements (check in cPanel before buying or deploying)

- **PHP 8.2 or 8.3** (cPanel → *Select PHP Version* / *MultiPHP Manager*) for the API subdomain.
- PHP extensions: Laravel 12 needs `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `session`, `tokenizer`, `xml`; this app also needs `pdo_mysql`, **`gd` with WebP support** and **`exif`** (photo rotation). Without WebP, WebP uploads fail with "image could not be read".
- PHP limits: `upload_max_filesize` ≥ 8M, `post_max_size` ≥ 10M, `memory_limit` ≥ 256M (image resizing).
- **MySQL 8 or MariaDB 10.4+**, `utf8mb4`. cPanel prefixes database and user names (`USER_dbname`).
- **SSH or cPanel Terminal** access, needed for `composer` and `php artisan` (migrations, storage link, caches). If the plan has no SSH, ask the host to enable it; do not expose artisan through a web route.
- **AutoSSL** (free HTTPS) on all three addresses.
- Node.js is **not** needed on the server: build the React sites on your computer and upload `dist/`.

## 3. Laravel API and admin panel

On your computer:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run prod          # admin panel assets into public/js, public/css (already committed)
```

Upload the project (without `node_modules`, `frontend/*/node_modules`, `.env`, `storage/logs/*`) to `/home/USER/platform`, or `git clone` it there over SSH and run `composer install --no-dev` on the server.

Create `/home/USER/platform/.env` from `.env.example`. Key values:

```env
APP_NAME="Pet Hub"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.example.com
APP_KEY=                      # php artisan key:generate (once; never change it later or signed links and encrypted data break)

DB_HOST=localhost
DB_DATABASE=USER_platform
DB_USERNAME=USER_platform
DB_PASSWORD=                  # from cPanel → MySQL Databases

FRONTEND_URL=https://example.com
CORS_ALLOWED_ORIGINS=https://example.com,https://matrimonial.example.com

SESSION_DRIVER=file           # or database
SESSION_SECURE_COOKIE=true
# Never set SESSION_DOMAIN=.example.com: the admin session must stay on api.example.com only.

QUEUE_CONNECTION=sync         # nothing is queued today; no worker needed
SEED_ADMIN_PASSWORD=          # set before the first seed, remove afterwards
```

Then, in the project folder over SSH:

```bash
php artisan migrate --force
php artisan db:seed --force          # roles, menus, settings, locations, plans (demo data is skipped in production)
php artisan storage:link             # public/storage → storage/app/public (listing and profile photos)
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache
```

If the host blocks symlinks, ask support to allow `storage:link`; copying files instead breaks every new upload.

Set the subdomain `api.example.com` document root to `/home/USER/platform/public` (cPanel → *Domains*). Open `https://api.example.com/login` to sign in to the admin panel.

## 4. Pet Hub customer site

```bash
cd frontend/petmart
VITE_API_BASE_URL=https://api.example.com/api/v1 npm run build
```

Upload **the contents of** `dist/` to the Pet Hub document root, including the hidden `.htaccess` (turn on "show hidden files" in File Manager). It sends every unknown path to `index.html`, so refreshing `/browse` or a listing page works.

## 5. Matrimonial customer site

```bash
cd frontend/matrimony
VITE_API_BASE_URL=https://api.example.com/api/v1/matrimony VITE_SITE_NAME=Matrimonial npm run build
```

Create the subdomain `matrimonial.example.com` and upload the contents of `dist/` (with `.htaccess`) to its document root.

The API address is fixed into each build: rebuild and re-upload when it changes.

## 6. Cron job (cPanel → *Cron Jobs*, every minute)

```
* * * * * cd /home/USER/platform && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Use the PHP path cPanel shows for your PHP version (often `/usr/local/bin/ea-php82`). This runs: `billing:expire-subscriptions` (hourly), `billing:remind-expiring` (daily 10:00), `listings:prune` (daily 03:30), `sanctum:prune-expired` (daily).

## 7. After going live

- Log in to the admin panel, change the super admin password, remove `SEED_ADMIN_PASSWORD` from `.env`, then `php artisan config:cache`.
- Admin → General settings: fill site name, hero text, contact details and social links for **each** website (use the "You are editing" box on that page). Phone fields (contact phone, WhatsApp) accept only an 11-digit mobile number; each social link must point to its own platform.
- Test on a phone: Pet Hub signup → post listing → approve in admin; Matrimonial OTP login → biodata → submit → approve; a test payment → approve. The full checklist is step 11 of the skill file.
- Backups: cPanel *Backup* or JetBackup for the database **and** `storage/app` (private NID and payment files are only there).

## 8. Things that differ from Docker and local development

| Topic | Local | cPanel |
|---|---|---|
| Matrimonial API calls | Vite proxy, no CORS | Real cross-site calls: `CORS_ALLOWED_ORIGINS` must list the Matrimonial address exactly (with `https://`, no trailing slash) |
| Login codes | Log file / `OTP_FIXED_CODE` | Real SMS gateway only |
| Scheduler | Not running unless started | Cron job (step 6) |
| React sites | `npm run dev` | Static files + `.htaccess` |
| Code changes | Instant | `git pull` (or upload), `composer install --no-dev`, `php artisan migrate --force`, re-cache (step 3); rebuild and re-upload `dist/` for React changes; `npm run prod` + upload `public/js`, `public/css` for admin changes |

## 9. When the sites grow

Shared hosting limits CPU, memory and processes per account. Move to a VPS (the Docker setup in this repository) when traffic grows, when you need queue workers (bulk SMS, notifications), or when image uploads become slow.
