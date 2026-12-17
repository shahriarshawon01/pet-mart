# Go-live plan

Status on 17 December 2026: all work is on `main` (commit `690d001`, pushed to `origin`). First upload to cPanel is planned for **18 December 2026**.

The GitHub repository is **public**: the server can `git clone` it without a key, but anyone can read the code. Never commit `.env`, passwords, API keys or customer data; `database/demo/` (demo faces) is git-ignored.

How to deploy: follow [`.claude/skills/cpanel-deploy/SKILL.md`](../.claude/skills/cpanel-deploy/SKILL.md) step by step (in Claude Code: `/cpanel-deploy`). This page lists what is specific to this launch: the open decision, the data to enter, and what is deliberately left for later.

---

## 1. Decision needed before deploying: launching without an SMS gateway

The SMS gateway will be bought later, after checking whether the market responds. Until then:

| Site | Without SMS |
|---|---|
| Pet Hub | Works: register and log in with phone + password. Only "Forgot password" fails (no code is sent), and admin has no member password reset today, so such members must register again with another number or wait for SMS. |
| Matrimonial | Works with option B (below): register and log in with phone + password. SMS-code login is switched off (`MATRIMONY_OTP_LOGIN=false`). Forgotten passwords are reset by staff (admin → Matrimonial → Profiles → key button). |

`OTP_FIXED_CODE` is **not** an option on the server: it would let anyone log in as any member, and the code ignores it unless `APP_ENV=local`.

Options for Matrimonial until the SMS gateway exists:

| Option | What it means | Work needed | Risk |
|---|---|---|---|
| **A. Pet Hub first** | Upload both, but announce only Pet Hub. Matrimonial stays unannounced (or shows "coming soon") until SMS is bought. | None | None; Matrimonial market is not tested yet |
| **B. Password login for Matrimonial** | Members register with phone + password, like Pet Hub. Phone numbers are not verified until SMS is added; NID verification and admin approval of every biodata still apply. | Backend + login page change, tests (about half a day) | Fake or mistyped numbers; must add OTP verification when SMS arrives |
| C. Email code | Send the login code by email through cPanel mail. | Mail setup + code change | Many members may not use email; mail may land in spam |

Recommendation: **A** if the goal is to launch tomorrow without new code; **B** if Matrimonial itself is what needs market testing.

Decision (18 December 2026): **B**, built and tested. Members register with phone, name and password; Pet Hub members log in with their Pet Hub password and accept the Matrimonial terms. Phone numbers stay unverified (`phone_verified_at` empty) until SMS is added.

When the SMS gateway is bought: bind it in `AppServiceProvider`, set `MATRIMONY_OTP_LOGIN=true`, `php artisan config:cache`. The login page then also offers "Log in with an SMS code", and a code login marks the phone verified. Still to build then: self-service "Forgot password" by SMS for Matrimonial.

## 2. Before deploying (on your computer)

- [ ] `git checkout main && git pull`; `git status` clean.
- [ ] `php artisan test` passes (118 tests on 18 December 2026).
- [x] Main domain: **sebadut.com** (the company, Seba Dut). Pet Hub and Matrimonial both run on this domain. Downloaded biodata PDFs print the Seba Dut logo and `www.sebadut.com` (`VITE_COMPANY_DOMAIN`, default `sebadut.com`).
- [x] Addresses (decided 17 December 2026): `pethub.sebadut.com` (Pet Hub), `matrimonial.sebadut.com` (Matrimonial), `api.sebadut.com` (API and admin). `sebadut.com` keeps its existing landing page; this deployment does not touch `public_html`. The runbook and `docs/DEPLOY_CPANEL.md` use these addresses.
- [ ] After launch: add the two site links to the landing page on `sebadut.com`.
- [ ] cPanel login, Terminal/SSH access and the MySQL password ready in a password manager (never in chat or files).
- [ ] Builds made with the real API address (runbook step 1).

## 3. Deploy

Runbook steps 1–13. Points that are easy to miss:

- Laravel code outside `public_html`; `api` domain document root = `platform/public`.
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `OTP_FIXED_CODE` empty, `CORS_ALLOWED_ORIGINS` with both site addresses.
- `php artisan key:generate` only once, ever.
- `db:seed` prints the super admin password once if `SEED_ADMIN_PASSWORD` is empty. Login is `admin@petmart.com`.
- Upload `dist/.htaccess` (show hidden files).
- Cron job every minute.
- `.env`: `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, so the log keeps 14 days and does not fill the disk.
- **Cloudflare:** if the domain's DNS is on Cloudflare, keep `api.sebadut.com` as **DNS only** (grey cloud). Laravel does not trust proxy headers yet (`TrustProxies` is not configured), so behind the orange cloud every visitor would look like one Cloudflare IP: the per-IP login limit would block real members and audit logs would record the wrong IP. The two React sites may use the orange cloud.

## 4. Enter real data in admin (day one)

- [ ] Change the super admin password; remove `SEED_*` passwords from `.env`; `php artisan config:cache`.
- [ ] **General settings, for each website** (use the "You are editing" box): site name, homepage text, contact phone (**11-digit mobile number**), email, footer text, social links (Facebook, LinkedIn, YouTube, Instagram, WhatsApp; leave empty to hide).
- [ ] **Plans & payment methods** (Matrimonial): real plan prices, durations and profile-view quotas (seeded: Basic 20, Standard 60, Premium 150).
- [ ] **Top-up pack** (Matrimonial): seeded `views_10` = 10 extra profile views for 199 BDT. The price is a test value; set the real one, or turn the pack off. Rules now in the code:
  - a profile a member opened once opens again for free while they have a plan with profile views, including after renewing;
  - buying a plan while one is running keeps the remaining days and unused credits (added on top);
  - a pack adds credits to the running paid plan without changing its end date, and cannot be bought without a paid plan;
  - when the plan ends, all profiles lock again until the member takes a new plan.
- [ ] **bKash, Nagad, Rocket numbers**: seeded with `01641959086`; replace with the real merchant/personal numbers or turn off unused methods.
- [ ] **Staff roles**: for every role tick the permissions **and** the website menu group (Pet Hub, Matrimonial). Without the menu group the role gets 403 on that website.

## 5. Left for later (not blockers for a market test)

| Item | When | Note |
|---|---|---|
| SMS gateway | After the market test | Implement a driver for `App\Services\Sms\SmsSender`, bind it in `AppServiceProvider`. Enables Matrimonial OTP and Pet Hub "Forgot password". If option B was chosen, add phone verification at the same time. |
| Terms and privacy pages | Before taking real Matrimonial members (personal data, NID) | Have a lawyer write them; bump `MATRIMONY_TERMS_VERSION`. |
| Unused permissions | Any time | `matrimony_catalog_delete`, `matrimony_consultant_delete` exist but no route uses them. |
| Pint style | Any time | 85 older PHP files fail `pint --test`; reformat in a separate commit. |

## 6. After launch

- Run the phone test checklist (runbook step 11) on Pet Hub, and on Matrimonial once login works.
- Add the two site links to the landing page (runbook step 12).
- Daily backups of the database and `storage/app` (runbook step 13).
