# Deploying to cPanel (sebadut.com)

How the platform runs on one cPanel account under the main domain **sebadut.com**, why it is set up this way, and what breaks if a step is skipped. Docker is not used on cPanel; everything below is manual.

For the ordered checklist (first deployment, updates, troubleshooting), follow [`.claude/skills/cpanel-deploy/SKILL.md`](../.claude/skills/cpanel-deploy/SKILL.md). In Claude Code it also runs as `/cpanel-deploy`. The launch decisions and open items are in [`GO_LIVE_PLAN.md`](GO_LIVE_PLAN.md).

**Assumptions**

- One cPanel account (called `USER` below) holds everything.
- `sebadut.com` is that account's main domain, so its document root is `public_html`.
- `sebadut.com` already has the Seba Dut landing page. **This deployment does not touch `public_html`.** Once both sites are live, add their links to that landing page.
- Addresses agreed on 17 December 2026: each product on its own subdomain.

---

## 1. The addresses

| Address | What it is | What is uploaded | cPanel document root |
| --- | --- | --- | --- |
| `https://sebadut.com` | Existing Seba Dut landing page (not in this repository) | nothing: leave it as it is | `/home/USER/public_html` |
| `https://pethub.sebadut.com` | Pet Hub customer site (React) | contents of `frontend/petmart/dist/` | `/home/USER/pethub.sebadut.com` |
| `https://matrimonial.sebadut.com` | Matrimonial customer site (React) | contents of `frontend/matrimony/dist/` | `/home/USER/matrimonial.sebadut.com` |
| `https://api.sebadut.com` | Laravel API for both sites, and the admin panel (`/login`, `/admin`) | the Laravel project | `/home/USER/platform/public` |

```
/home/USER/
├── public_html/                     sebadut.com            existing landing page: do not touch
├── pethub.sebadut.com/              pethub.sebadut.com     Pet Hub build (index.html, assets/, brand/, .htaccess)
├── matrimonial.sebadut.com/         matrimonial.sebadut.com Matrimonial build
└── platform/                        Laravel code, NOT web-reachable
    ├── public/                      api.sebadut.com        the only web-reachable folder
    │   └── storage → ../storage/app/public   (symlink from `php artisan storage:link`)
    ├── storage/app/public/          listing photos, profile photos, banners
    ├── storage/app/private/         NID scans, selfies, payment screenshots (never public)
    ├── .env                         secrets: never inside public_html
    └── vendor/
```

**Why the Laravel code lives in `/home/USER/platform` and not in `public_html`.** Only `platform/public` may be reachable from the web. If the whole project sat in `public_html`, anyone could download `.env` (database password, `APP_KEY`) and the private NID files.

## 2. How the pieces work together

```
Visitor's browser
   │
   ├── https://pethub.sebadut.com ──────► static files (React)
   │        │  JavaScript calls
   │        └──────────────────────────► https://api.sebadut.com/api/v1/...              ┐
   │                                                                                       │  one Laravel app,
   ├── https://matrimonial.sebadut.com ─► static files (React)                             │  one database,
   │        │  JavaScript calls                                                            │  one admin panel
   │        └──────────────────────────► https://api.sebadut.com/api/v1/matrimony/...    │
   │                                                                                       │
   ├── Staff ──────────────────────────► https://api.sebadut.com/login → /admin          ┘
   │
   └── https://sebadut.com ────────────► existing landing page (add links to both sites after launch)
```

- **One backend, two websites.** Each request says which website it is for (the API path for members, the "You are editing" switch for staff), so settings, plans, payments and admin roles stay separate per website. One database holds both.
- **The React sites are only static files.** They have no server code. The API address is baked in when they are built (`VITE_API_BASE_URL`), so a change of API address means rebuild and re-upload.
- **CORS.** The browser only lets `pethub.sebadut.com` and `matrimonial.sebadut.com` read API answers if Laravel lists them in `CORS_ALLOWED_ORIGINS`. The exact form matters: `https://`, no trailing slash. A missing entry shows as "Listings could not be loaded" or "Network error", while the API itself works.
- **Logins.**
  - Members of both sites log in with an API token, kept in the browser for that one subdomain. Pet Hub and Matrimonial logins are therefore separate, even for the same phone number.
  - Staff log in to the admin panel with a session cookie on `api.sebadut.com` only. Do **not** set `SESSION_DOMAIN=.sebadut.com`: it would send the admin cookie to every subdomain.
- **Photos.** Uploads are stored by Laravel under `platform/storage/app` and served from `https://api.sebadut.com/storage/...` through the `storage:link` symlink. Private files (NID, selfie, payment screenshots) are never under `public/`; staff get a short-lived signed link, and every link is written to the audit log.
- **Brand on documents.** The Matrimonial build prints the Seba Dut logo and `www.sebadut.com` on downloaded biodata (`VITE_COMPANY_DOMAIN`). That link lands on the existing landing page, so add the Pet Hub and Matrimonial links there after launch.
- **Cloudflare.** If the domain's DNS is on Cloudflare, keep `api.sebadut.com` as **DNS only** (grey cloud). Laravel does not trust proxy headers yet (`TrustProxies` is not configured), so behind the orange cloud every visitor would look like one Cloudflare IP: the per-IP login limit would block real members and audit logs would record the wrong IP. The two React sites may use the orange cloud.
- **HTTPS.** AutoSSL issues free certificates for each subdomain separately. The `.htaccess` of both React sites forces HTTPS.

## 3. Must fix before going live

| # | Issue | Why it matters | What to do |
| --- | --- | --- | --- |
| 1 | **No SMS gateway.** `LogSmsSender` is bound; codes go to the log file only. | Both sites work with phone + password; phone numbers are not verified. Pet Hub "Forgot password" sends nothing; Matrimonial passwords are reset by staff. | Keep `MATRIMONY_OTP_LOGIN=false`. Later: integrate a Bangladesh SMS provider behind `App\Services\Sms\SmsSender`, bind it, set `MATRIMONY_OTP_LOGIN=true`. Never use `OTP_FIXED_CODE` on the server. |
| 2 | **Cron job for the scheduler.** | Without it subscriptions never expire, reminders are never sent, old listings and expired tokens are never cleaned. | Section 8. |
| 3 | **Plan prices and payment numbers are test values.** | bKash, Nagad and Rocket are seeded active with `01641959086`; prices and profile-view quotas are examples. | Admin → Matrimonial → Plans & payment methods. |
| 4 | **Terms and privacy pages are drafts.** | Legal exposure (personal data, NID). | Have a lawyer write them; set `MATRIMONY_TERMS_VERSION` in `.env` when they change, so members accept the new version. |
| 5 | **Development-only settings.** | `OTP_FIXED_CODE` lets anyone log in; `APP_DEBUG=true` shows secrets in error pages. | Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `OTP_FIXED_CODE` empty. |
| 6 | **Demo data.** | Fake members, payments and NID files. | Never copy the development database or `storage/app`. `MatrimonyDemoSeeder`, `MatrimonyShowcaseSeeder` and the Pet Hub demo accounts skip themselves when `APP_ENV=production`. |

## 4. Hosting requirements (check before buying or deploying)

- **PHP 8.2 or 8.3** for `api.sebadut.com` (cPanel → MultiPHP Manager). The static sites do not need PHP.
- PHP extensions:
  - Laravel 12 needs: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `session`, `tokenizer`, `xml`.
  - This app also needs: `pdo_mysql`, **`gd` with WebP support** and **`exif`** (photo rotation).
  - Without WebP support, WebP uploads fail with "image could not be read".
- PHP limits: `upload_max_filesize` at least 8M, `post_max_size` at least 10M, `memory_limit` at least 256M (image resizing).
- **MySQL 8 or MariaDB 10.4+**, `utf8mb4`. cPanel prefixes database and user names (`USER_platform`).
- **SSH or cPanel Terminal**, needed for `composer` and `php artisan`. If the plan has none, ask the host; never expose artisan through a web route.
- **Apache with `mod_rewrite` and `mod_headers`** (standard on cPanel) for the `.htaccess` files.
- **Symlinks allowed** (`storage:link`).
- Node.js is **not** needed on the server: build on your computer and upload the results.

## 5. Laravel API and admin panel (`api.sebadut.com`)

On your computer:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run prod          # admin panel assets into public/js, public/css (committed, versioned by mix-manifest.json)
```

Put the project in `/home/USER/platform`, either with `git clone` over SSH (then `composer install --no-dev` on the server) or as a zip of the committed files. Never upload `.env`, `node_modules`, `frontend/*/node_modules` or anything under `storage/app` from your computer.

`/home/USER/platform/.env` (copy `.env.example`, then edit):

```env
APP_NAME="Pet Hub"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.sebadut.com          # photo links are built from this
APP_KEY=                                 # php artisan key:generate, once; never change it later

DB_HOST=localhost
DB_DATABASE=USER_platform
DB_USERNAME=USER_platform
DB_PASSWORD=                             # type it on the server only

FRONTEND_URL=https://pethub.sebadut.com
CORS_ALLOWED_ORIGINS=https://pethub.sebadut.com,https://matrimonial.sebadut.com

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
# Never set SESSION_DOMAIN: the admin session must stay on api.sebadut.com only.

QUEUE_CONNECTION=sync                    # nothing is queued today; no worker needed
LOG_CHANNEL=daily                        # one file per day, kept 14 days
LOG_LEVEL=warning
OTP_FIXED_CODE=                          # must stay empty
MATRIMONY_OTP_LOGIN=false                # SMS-code login off until an SMS gateway is live
SEED_ADMIN_PASSWORD=                     # first seed only, then remove
```

Then, in `/home/USER/platform` over SSH:

```bash
php artisan key:generate --force     # first deployment only
php artisan migrate --force
php artisan db:seed --force          # roles, menus, settings, locations, plans; demo data is skipped in production
php artisan storage:link             # public/storage → storage/app/public
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache
```

- `key:generate` runs **once**. A new key breaks encrypted contact details, NID numbers and signed links.
- `db:seed` creates the super admin `admin@petmart.com` and, if `SEED_ADMIN_PASSWORD` is empty, prints a random password **once**.
- If `storage:link` fails, ask the host to allow symlinks. Copying the folder instead breaks every new upload.

Check: `https://api.sebadut.com/login` shows the admin login page.

## 6. Pet Hub (`pethub.sebadut.com`)

```bash
cd frontend/petmart
VITE_API_BASE_URL=https://api.sebadut.com/api/v1 npm run build
```

Upload **the contents of** `dist/` to `/home/USER/pethub.sebadut.com`, including the hidden `.htaccess` (File Manager → Settings → show hidden files).

The `.htaccess`:
- sends every unknown path to `index.html`, so refreshing `/browse` or a listing page works;
- forces HTTPS;
- caches the hashed build files for a year but never `index.html`, so visitors get a new build at once.

## 7. Matrimonial (`matrimonial.sebadut.com`)

```bash
cd frontend/matrimony
VITE_API_BASE_URL=https://api.sebadut.com/api/v1/matrimony VITE_SITE_NAME=Matrimonial VITE_COMPANY_DOMAIN=sebadut.com npm run build
```

Upload the contents of `dist/` (with `.htaccess`) to `/home/USER/matrimonial.sebadut.com`.

## 8. Landing page (`sebadut.com`)

The landing page already exists and is not part of this repository. Do not upload anything to `public_html` during this deployment.

After both sites pass the tests in section 10, add two links to it:

- `https://pethub.sebadut.com`
- `https://matrimonial.sebadut.com`

Downloaded Matrimonial biodata print `www.sebadut.com`. Make sure `www.sebadut.com` opens the landing page (or redirects to `sebadut.com`).

## 9. Cron job (cPanel → Cron Jobs, once per minute)

```
* * * * * cd /home/USER/platform && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Use the PHP path cPanel shows for PHP 8.2/8.3 (often `/opt/cpanel/ea-php82/root/usr/bin/php`). It runs:

- `billing:expire-subscriptions`: hourly.
- `billing:remind-expiring`: daily at 10:00.
- `listings:prune`: daily at 03:30.
- `sanctum:prune-expired`: daily.

Times are Asia/Dhaka.

## 10. After going live

- Log in to the admin panel, change the super admin password, remove `SEED_ADMIN_PASSWORD` from `.env`, then `php artisan config:cache`.
- Admin → General settings: fill in the site name, homepage text, contact details and social links for **each** website. Use the "You are editing" box on that page to switch websites.
  - Phone fields (contact phone, WhatsApp) accept only an 11-digit mobile number.
  - Each social link must point to its own platform.
- Test on a phone. The full checklist is step 11 of the skill file.
  - Pet Hub: sign up → post a listing → approve it in admin.
  - Matrimonial: login → biodata → submit → approve.
  - A test payment → approve it.
- Backups (cPanel Backup or JetBackup), daily:
  - the database;
  - `/home/USER/platform/storage/app`. Photos, NID scans and payment screenshots exist only there; a database backup alone loses them.

## 11. Things that differ from local development

| Topic | Local | cPanel |
| --- | --- | --- |
| API calls from the sites | Vite proxy, no CORS | Real cross-site calls: both site addresses must be in `CORS_ALLOWED_ORIGINS` |
| Login codes | Log file / `OTP_FIXED_CODE` | Real SMS gateway only |
| Scheduler | Not running unless started | Cron job (section 9) |
| React sites | `npm run dev` | Static files + `.htaccess` |
| Photos | `localhost:8000/storage/...` | `api.sebadut.com/storage/...` (from `APP_URL`) |
| Code changes | Instant | See the next table |

How to update each part:

| What changed | What to do |
| --- | --- |
| Backend | `git pull`, `composer install --no-dev`, `php artisan migrate --force`, then re-cache (section 5). |
| A React site | Rebuild it and re-upload the contents of `dist/`. |
| Admin panel | `npm run prod`, commit `public/js`, `public/css` and `public/mix-manifest.json`, then pull. |

## 12. When the sites grow

Shared hosting limits CPU, memory and processes per account. Move the API to a VPS (the Docker setup in this repository) when traffic grows, when you need queue workers (bulk SMS, notifications), or when image uploads become slow. The subdomains stay the same: only the DNS record for `api.sebadut.com` changes.
