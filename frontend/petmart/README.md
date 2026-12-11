# PetMart customer site

React 18 + Vite + Tailwind 4 (JavaScript). Members browse, post and manage pet listings, send inquiries and keep a wishlist. Data comes from the Laravel API at `/api/v1`.

Business rules for this site: see the root `README.md` and `docs/PLATFORM_ROADMAP.md`.

## Run locally

Needs the Laravel API running (`php artisan serve --port=8000` in the project root, or Docker on port 8080).

```bash
cd frontend/petmart
cp .env.example .env      # first time only; points to http://localhost:8000/api/v1
npm install               # first time only
npm run dev
```

Open **http://localhost:5173**.

If Laravel runs in Docker (port 8080), set `VITE_API_BASE_URL=http://localhost:8080/api/v1` in `.env` and restart `npm run dev`.

## Build for production

```bash
VITE_API_BASE_URL=https://api.example.com/api/v1 npm run build
```

Upload the contents of `dist/` (including the hidden `.htaccess`) to the website's document root. `VITE_API_BASE_URL` is fixed into the build, so rebuild whenever the API address changes. Deployment steps: `docs/DEPLOY_CPANEL.md`.

## Notes

- `dist/` and `node_modules/` are not committed.
- The API must list this site's address in `CORS_ALLOWED_ORIGINS` (Laravel `.env`).
