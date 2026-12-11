# Matrimony customer site

React 18 + TypeScript + Vite + Tailwind 4 + TanStack Query. Members log in with a mobile number and SMS code, build a biodata, search profiles, send interests, request contact details, chat and buy plans (manual bKash/Nagad/Rocket payment). Same colours as PetMart.

Data comes from the Laravel API at `/api/v1/matrimony`. Business rules: `docs/PLATFORM_ROADMAP.md` (section 7) and the module in `app/Modules/Matrimony`.

## Run locally

Needs the Laravel API running on `127.0.0.1:8000` (`php artisan serve --port=8000` in the project root).

```bash
cd frontend/matrimony
npm install               # first time only
npm run dev
```

Open **http://localhost:5174**.

No `.env` is needed in development: Vite forwards every `/api/...` request to `http://127.0.0.1:8000`, so CORS does not apply. If Laravel runs elsewhere, start with `VITE_DEV_API_TARGET=http://localhost:8080 npm run dev`.

### Logging in during development

- Real SMS is not sent yet. The login code is written to `storage/logs/laravel.log`.
- With `APP_ENV=local`, setting `OTP_FIXED_CODE` in the Laravel `.env` makes every code the same. It is ignored in any other environment; never set it on a server.
- Demo members (from `MatrimonyDemoSeeder`): `01300000001` to `01300000016`.

## Commands

| Command | What it does |
|---|---|
| `npm run dev` | Development server on port 5174 |
| `npm run typecheck` | TypeScript check only |
| `npm run build` | Type check, then production build into `dist/` |
| `npm run preview` | Serve the production build locally |

## Build for production

```bash
VITE_API_BASE_URL=https://api.example.com/api/v1/matrimony npm run build
```

Upload the contents of `dist/` (including the hidden `.htaccess`) to the matrimony subdomain's document root. Deployment steps: `docs/DEPLOY_CPANEL.md`.

## Structure

```
src/
  lib/          api client (token, envelope, errors), types, formatters
  context/      AuthContext (token + /me)
  hooks/        lookups, site settings, profile actions, page title
  components/   ui/ (Button, Field, Modal…), layout/ (Navbar, Footer, BottomNav…), profile/ (card, filters)
  pages/        public pages; account/ for logged-in member pages; info/ for static pages
```

## Not done yet

Bangla/English switch, PWA, form library (React Hook Form + Zod). Terms and privacy pages are drafts and must be written by a lawyer before launch.
