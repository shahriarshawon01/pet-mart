---
name: cpanel-deploy
description: Step-by-step runbook for putting this platform (Laravel API + admin panel, Pet Hub site, Matrimonial site) on a cPanel host, and for updating it later. Use when the user asks to deploy, upload, go live, or update the live site on cPanel.
---

# Deploy to cPanel

Runbook for the first deployment and for later updates. Background, hosting requirements and the reasons behind each step are in [docs/DEPLOY_CPANEL.md](../../../docs/DEPLOY_CPANEL.md); this file is the ordered checklist.

**Addresses** (agreed 17 December 2026: main domain `sebadut.com`, each product on its own subdomain). Why it is laid out this way: [docs/DEPLOY_CPANEL.md](../../../docs/DEPLOY_CPANEL.md) sections 1 and 2.

| Address | Serves | Document root |
|---|---|---|
| `sebadut.com` | Existing Seba Dut landing page. **Not touched by this deployment** | `/home/USER/public_html` |
| `pethub.sebadut.com` | Pet Hub customer site | `/home/USER/pethub.sebadut.com` |
| `matrimonial.sebadut.com` | Matrimonial customer site | `/home/USER/matrimonial.sebadut.com` |
| `api.sebadut.com` | Laravel API and admin panel | `/home/USER/platform/public` |

`USER` is the cPanel account name. The Laravel code lives in `/home/USER/platform`, **outside** `public_html`. After launch, add the two site links to the landing page.

## Rules while doing this

- Never paste passwords, `APP_KEY`, database passwords or SMS keys into chat, tickets or commits. Type them straight into cPanel or the server `.env`.
- Production `.env` must have `APP_ENV=production`, `APP_DEBUG=false` and **no** `OTP_FIXED_CODE`. A fixed OTP on a live server lets anyone log in as any member.
- Do not copy the local database to the server. It holds demo members, test payments and test NID files.
- Deploy only committed code. `git status` must be clean before step 1.

## Blockers to clear before going live

| Blocker | Effect if skipped | Fix |
|---|---|---|
| No SMS gateway (`LogSmsSender` is bound in `app/Providers/AppServiceProvider.php`) | Both sites use phone + password, so register and login work. Phone numbers are not verified, Pet Hub "Forgot password" sends nothing, and Matrimonial forgotten passwords are reset by staff | Keep `MATRIMONY_OTP_LOGIN=false`. When a Bangladesh SMS provider is bought: bind it behind `App\Services\Sms\SmsSender`, then set `MATRIMONY_OTP_LOGIN=true`. Never use `OTP_FIXED_CODE` as a workaround |
| Terms and privacy pages are drafts | Legal exposure (personal data, NID) | Have a lawyer write them; bump `MATRIMONY_TERMS_VERSION` |
| Plan prices and payment numbers are test values | Members pay the wrong amount or to the wrong number | Admin → Matrimonial → Plans & payment methods (step 10) |

---

## Step 1. Check and build on your computer

```bash
git status                                   # must be clean (commit first)
php artisan test                             # all must pass
npm ci && npm run prod                       # admin panel assets → public/js, public/css

cd frontend/petmart
npm ci
VITE_API_BASE_URL=https://api.sebadut.com/api/v1 npm run build

cd ../matrimony
npm ci
VITE_API_BASE_URL=https://api.sebadut.com/api/v1/matrimony VITE_SITE_NAME=Matrimonial VITE_COMPANY_DOMAIN=sebadut.com npm run build
cd ../..
```

Check: `frontend/petmart/dist/.htaccess` and `frontend/matrimony/dist/.htaccess` exist. The API address is fixed into each build; if it changes, rebuild.

## Step 2. Prepare cPanel

1. **MultiPHP Manager**: set PHP **8.2 or 8.3** for `api.sebadut.com`.
2. **Select PHP Version → Extensions**: enable `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `xml`, `dom`, `tokenizer`, `ctype`, `exif`, `gd` (with WebP).
3. **MultiPHP INI Editor**: `upload_max_filesize = 8M`, `post_max_size = 10M`, `memory_limit = 256M`.
4. **Terminal** (or SSH) must be available. If not, ask the host to enable it.

## Step 3. Database

cPanel → **MySQL Databases**:

1. Create database `USER_platform`.
2. Create user `USER_platform` with a strong password (keep it in your password manager).
3. Add the user to the database with **All privileges**.

## Step 4. Domains and document roots

`sebadut.com` is the account's main domain, so it already exists with `public_html` as its root. cPanel → **Domains** → Create a new domain for each subdomain (untick "Share document root"):

| Domain | Document root |
|---|---|
| `api.sebadut.com` | `/home/USER/platform/public` |
| `pethub.sebadut.com` | `/home/USER/pethub.sebadut.com` |
| `matrimonial.sebadut.com` | `/home/USER/matrimonial.sebadut.com` |

If DNS is not managed by this cPanel (for example Cloudflare), add an `A` record for `api`, `pethub` and `matrimonial` pointing to the server IP shown in cPanel.

**Cloudflare:** if the domain's DNS is on Cloudflare, keep `api.sebadut.com` as **DNS only** (grey cloud). Laravel does not trust proxy headers yet (`TrustProxies` is not configured), so behind the orange cloud every visitor would look like one Cloudflare IP: the per-IP login limit would block real members and audit logs would record the wrong IP. The two React sites may use the orange cloud.

Then **SSL/TLS Status** → Run AutoSSL so all three subdomains have HTTPS. Wait until each shows a valid certificate before testing.

## Step 5. Upload the Laravel code

**A. With Git (preferred).** In cPanel Terminal:

```bash
cd ~
git clone <your-repository-url> platform
cd platform
git checkout <release-branch>
composer install --no-dev --optimize-autoloader
```

**B. Without Git.** On your computer:

```bash
composer install --no-dev --optimize-autoloader
git archive -o platform.zip HEAD          # committed files only, no .env, no node_modules
zip -r platform.zip vendor                # add vendor/ if the host has no composer
```

Upload `platform.zip` to `/home/USER` in File Manager, extract it into `platform/`, then delete the zip.

Never upload `.env`, `node_modules/`, `frontend/*/node_modules/` or anything under `storage/app` from your computer.

## Step 6. Production `.env`

In `/home/USER/platform`: `cp .env.example .env`, then edit `.env` (File Manager → Edit):

```env
APP_NAME="Pet Hub"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.sebadut.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=USER_platform
DB_USERNAME=USER_platform
DB_PASSWORD=                     # type it here, from step 3

FRONTEND_URL=https://pethub.sebadut.com
CORS_ALLOWED_ORIGINS=https://pethub.sebadut.com,https://matrimonial.sebadut.com

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync
LOG_CHANNEL=daily                # one log file per day, kept 14 days
LOG_LEVEL=warning

OTP_FIXED_CODE=                  # must stay empty on the server
MATRIMONY_OTP_LOGIN=false        # SMS-code login off until an SMS gateway is live; members use phone + password
SEED_ADMIN_PASSWORD=             # set for the first seed only, remove in step 10
SEED_DEMO_PASSWORD=
```

- `CORS_ALLOWED_ORIGINS` must match the browser address exactly: `https://`, no trailing slash.
- Only the two product sites call the API, so only they are listed. The landing page makes no API calls.
- Do not set `SESSION_DOMAIN`; the admin session must stay on `api.sebadut.com`.

## Step 7. Install the application (Terminal, in `/home/USER/platform`)

```bash
php artisan key:generate --force     # first deployment only; never run it again
php artisan migrate --force
php artisan db:seed --force          # roles, menus, settings, locations, plans; demo data is skipped in production
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
chmod -R 775 storage bootstrap/cache
```

- `key:generate` runs **once**. A new key breaks encrypted contact details and signed links.
- `db:seed` creates the super admin **`admin@petmart.com`**. If `SEED_ADMIN_PASSWORD` was empty, it prints a random password **once** in the Terminal: copy it into your password manager straight away.
- If `storage:link` fails, ask the host to allow symlinks. Copying the folder instead breaks every new upload.

Check: `https://api.sebadut.com/login` shows the admin login page.

## Step 8. Upload the customer sites

File Manager → Settings → tick **Show hidden files (dotfiles)**.

| Upload the contents of | To |
|---|---|
| `frontend/petmart/dist/` | `/home/USER/pethub.sebadut.com/` |
| `frontend/matrimony/dist/` | `/home/USER/matrimonial.sebadut.com/` |

Upload the **contents** (`index.html`, `assets/`, `brand/`, `.htaccess`), not the folder itself. Without `.htaccess`, refreshing any inner page gives 404. Do not upload anything to `public_html`: the landing page is already there.

## Step 9. Cron job

cPanel → **Cron Jobs** → Once per minute:

```
* * * * * cd /home/USER/platform && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Use the PHP path cPanel shows for PHP 8.2/8.3 (often `/opt/cpanel/ea-php82/root/usr/bin/php`). It runs subscription expiry (hourly), expiry reminders (10:00 daily), listing pruning (03:30 daily) and token cleanup (daily). Times are Asia/Dhaka.

## Step 10. First login and settings

1. Log in at `https://api.sebadut.com/login` as `admin@petmart.com` (password from step 6 or 7). Change the password at once.
2. Create staff roles (Admin → Access control → Roles, then Role permissions). For each role tick the permissions **and** the website menu group (Pet Hub, Matrimonial) it may work on; without the menu group the role gets 403 on that website.
3. Remove `SEED_ADMIN_PASSWORD` and `SEED_DEMO_PASSWORD` from `.env`, then `php artisan config:cache`.
4. Admin → **General settings**. Use the "You are editing" box to choose the website, and fill in each one (**Pet Hub**, then **Matrimonial**):
   - Site name, tagline, homepage text and banner.
   - Contact phone: an **11-digit mobile number** (01XXXXXXXXX); anything else is refused.
   - Contact email, footer text, notice box, copyright name.
   - Social media: Facebook, LinkedIn, YouTube, Instagram links (each must be on its own site) and WhatsApp number (11 digits). Empty fields are hidden in the footer.
5. Admin → Matrimonial → **Plans & payment methods**:
   - Set the real price, duration, profile-view quota and features of each plan.
   - Set the real bKash, Nagad and Rocket numbers (seeded with `01641959086`), and turn off any method you do not use.

## Step 11. Test on a phone before announcing

- [ ] `https://pethub.sebadut.com`: register with an 11-digit number, post a listing, approve it in admin, see it live.
- [ ] Register again with the same number: refused with "already registered".
- [ ] `https://matrimonial.sebadut.com`: Create account (phone + password), create a biodata, submit, approve in admin. The login page must **not** show "Log in with an SMS code".
- [ ] Log in to Matrimonial with a Pet Hub account's phone and password: it asks to accept the terms, then logs in.
- [ ] Admin → Matrimonial → Profiles → key button: a new password is shown once, and the member can log in with it.
- [ ] On the free plan, opening a profile goes to the Plans page; photos are blurred.
- [ ] Payment: choose a plan, pick bKash, see the number, submit a TrxID; approve it in admin → Payments; the profile-view quota and photos open.
- [ ] Footer of both sites shows the contact phone and the social icons that were filled in.
- [ ] Refresh an inner page (for example `/plans`) on both sites: no 404.
- [ ] Download a biodata PDF: the Seba Dut logo and `www.sebadut.com` show top right.
- [ ] Upload a profile photo and a listing photo: both display.

## Step 12. Add the links to the landing page

When step 11 passes, add `https://pethub.sebadut.com` and `https://matrimonial.sebadut.com` to the existing landing page on `sebadut.com` (it is not in this repository). Check that `www.sebadut.com` also opens it, because downloaded biodata print `www.sebadut.com`.

## Step 13. Backups

cPanel **Backup** or JetBackup, daily: the database **and** `/home/USER/platform/storage/app` (NID scans and payment screenshots exist only there).

---

## Updating the live site later

```bash
# On your computer: commit, test, rebuild what changed (step 1)
# On the server (Terminal):
cd ~/platform
php artisan down
git pull                                  # or upload and extract the new zip
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

- Changed React code: rebuild and re-upload that site's `dist/` contents (step 8).
- Changed admin panel code: `npm run prod`, commit `public/js`, `public/css` and `public/mix-manifest.json`, then pull.
- Changed settings or seed data: run only the migration; do not re-run `db:seed` unless the change note says so.

## Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| 500 error on every API page | `.env` missing or wrong, or no `APP_KEY` | Check `storage/logs/laravel.log`; fix `.env`; `php artisan config:cache` |
| Settings changed in `.env` have no effect | Config is cached | `php artisan config:cache` |
| Customer site shows "Network error"; browser console says CORS | Site address not in `CORS_ALLOWED_ORIGINS` | Add the exact `https://` address, then `php artisan config:cache` |
| 404 when refreshing an inner page | `.htaccess` not uploaded | Upload `dist/.htaccess` (show hidden files) |
| Photos upload but do not display | `storage:link` missing | `php artisan storage:link` |
| "Image could not be read" for WebP | `gd` without WebP | Enable WebP in PHP extensions or ask the host |
| Subscriptions never expire | Cron missing or wrong PHP path | Recheck step 9 |
| Admin footer or settings show old text | Public settings cache | Save the setting again in admin, or `php artisan cache:clear` |
