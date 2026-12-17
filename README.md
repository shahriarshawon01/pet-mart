# 🐾 Pet Hub — Pet & Pet Supplies Marketplace (with Matrimonial)

[![Laravel Version](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%20%7C%208.3-777BB4?style=for-the-badge&logo=php)](https://php.net)
[![React Version](https://img.shields.io/badge/React-18.x-61DAFB?style=for-the-badge&logo=react)](https://react.dev)
[![Vite](https://img.shields.io/badge/Vite-6.x-646CFF?style=for-the-badge&logo=vite)](https://vitejs.dev)
[![Vue Version](https://img.shields.io/badge/Admin%20Vue-2.6-4FC08D?style=for-the-badge&logo=vuedotjs)](https://vuejs.org)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql)](https://www.mysql.com)
[![Docker](https://img.shields.io/badge/Docker-Enabled-2496ED?style=for-the-badge&logo=docker)](https://www.docker.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

**Pet Hub** (formerly PetMart) is a comprehensive, full-stack pet marketplace and classifieds platform designed for buying, selling, adopting, and rehoming pets, as well as trading pet food, accessories, and supplies across Bangladesh.

The same Laravel app also runs a second website, **Matrimonial** (marriage biodata with moderated profiles, consent-based contact sharing and paid plans). Both websites share one database, one API and one admin panel.

The repository contains:
1. **Pet Hub customer site** (`frontend/petmart`, React 18 + Vite): search, filter by dynamic attributes, inquiries to sellers, wishlist, posting listings.
2. **Matrimonial customer site** (`frontend/matrimony`, React 18 + TypeScript + Vite): OTP login, biodata, search, interests, contact requests, chat, plans. See [`frontend/matrimony/README.md`](frontend/matrimony/README.md).
3. **Admin panel** (Laravel + Vue 2, served by Laravel at `/admin`): moderation queues for both websites, a website switcher, roles and permissions.
4. **REST API** (Laravel 12): `/api/v1/*` for Pet Hub, `/api/v1/matrimony/*` for Matrimonial, `/api/v1/admin/*` for the admin panel.

### Where everything runs (local development)

| What | Folder | Start command | URL |
|---|---|---|---|
| Laravel API + admin panel | project root | `php artisan serve --port=8000` | http://localhost:8000 (admin: http://localhost:8000/admin, login: `/login`) |
| Pet Hub customer site | `frontend/petmart` | `npm run dev` | http://localhost:5173 |
| Matrimonial customer site | `frontend/matrimony` | `npm run dev` | http://localhost:5174 |
| MySQL (Docker) | — | `docker-compose up -d` | `127.0.0.1:3309` |
| Laravel in Docker (instead of `artisan serve`) | — | `docker-compose up -d` | http://localhost:8080 |
| phpMyAdmin (Docker) | — | `docker-compose up -d` | http://localhost:8081 |

In the admin panel, the switcher in the top bar chooses which website you work on (Pet Hub or Matrimonial). The General settings page also has its own "You are editing" box, so check it before saving.

### Production layout (sebadut.com; the main domain keeps its own landing page)

| Address | Serves | Folder to deploy |
|---|---|---|
| `https://pethub.sebadut.com` | Pet Hub customer site | `frontend/petmart/dist` |
| `https://matrimonial.sebadut.com` | Matrimonial customer site | `frontend/matrimony/dist` |
| `https://api.sebadut.com` | Laravel API and admin panel (`/admin`) | project root, document root = `public/` |

Launch plan, open decisions and day-one admin data: [`docs/GO_LIVE_PLAN.md`](docs/GO_LIVE_PLAN.md).

cPanel deployment: step-by-step runbook in [`.claude/skills/cpanel-deploy/SKILL.md`](.claude/skills/cpanel-deploy/SKILL.md) (in Claude Code: `/cpanel-deploy`); background and known issues in [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md).

---

## 📑 Table of Contents

- [Where everything runs](#where-everything-runs-local-development)
- [Key Features](#-key-features)
  - [Marketplace & Buyer Experience](#1-marketplace--buyer-experience)
  - [Seller Experience](#2-seller-experience)
  - [Admin Moderation & Governance](#3-admin-moderation--governance)
- [System Architecture](#-system-architecture)
- [Tech Stack](#-tech-stack)
- [Directory Structure](#-directory-structure)
- [Database Schema & Data Models](#-database-schema--data-models)
- [REST API Endpoints Overview](#-rest-api-endpoints-overview)
- [Installation & Local Setup](#-installation--local-setup)
  - [Option A: Local Development Setup](#option-a-local-development-setup)
  - [Option B: Docker Compose Setup](#option-b-docker-compose-setup)
- [Default Demo Credentials](#-default-demo-credentials)
- [Environment Variables Guide](#-environment-variables-guide)
- [Platform rules (both websites)](#-platform-rules-both-websites)
- [Deploying to cPanel](.claude/skills/cpanel-deploy/SKILL.md)
- [Contributing](#-contributing)
- [License](#-license)

---

## ✨ Key Features

### 1. Marketplace & Buyer Experience
- **Hierarchical Category Navigation**: Pets & Animals (Dogs, Cats, Birds, Fish & Aquatics) and Pet Supplies & Accessories (Food, Cages, Toys, Healthcare).
- **Dynamic Attribute Filtering (EAV Engine)**: Search by breed (Persian, Siberian Husky, etc.), age, gender, and vaccination status without hardcoded schema constraints.
- **Bangladesh Geolocation Engine**: Filter listings hierarchically by Division (e.g., Dhaka, Chittagong, Sylhet, Rajshahi), District (Dhaka City, Gazipur), and Area (Dhanmondi, Uttara, Gulshan, Mirpur) with dual English and Bangla name support.
- **Listing Types Supported**:
  - `sell`: Direct sale
  - `adopt`: Free pet adoption
  - `lost`: Missing pet reports
  - `found`: Found pet reports
  - `stud_service`: Breeding services
- **Multi-Factor Search & Sorting**: Price range, keyword query, latest listings, price low-to-high, price high-to-low, and popularity/views.
- **In-App Messaging / Inquiries**: Direct chat threads between buyers and sellers with unread state tracking.
- **Wishlist & Saved Items**: Save favorite pets and accessories for quick access.
- **Ratings & Reviews**: 1-5 star review system for verified buyer-seller transactions.
- **Listing Abuse Reporting**: Flag spam, illegal animal trade, or fraudulent listings directly to moderators.

### 2. Seller Experience
- **Rich Listing Creator**: Multi-image photo upload, category-dependent dynamic attribute inputs, address selector, price negotiator flag, and condition selector (`new` / `used`).
- **Seller Dashboard**: Real-time management of active listings, pending moderation submissions, and sold listings.
- **One-Click Sold Toggle**: Quickly mark sold pets/items to update marketplace stock.
- **Verified Seller Status**: Verified seller trust badge displayed on seller profiles and product pages.

### 3. Admin Moderation & Governance
- **Interactive Dashboard & Analytics**:
  - Visual metrics powered by ApexCharts.
  - Active, Pending, Sold, and Rejected listing statistics.
  - Category distribution breakdowns and recent marketplace activities.
- **Moderation Approval Queue**:
  - Review submitted listings before they appear on the public marketplace.
  - One-click listing approval.
  - Rejection with mandatory audit trail reason logged in `admin_moderation_logs`.
- **Dynamic Category & Spec Builder**:
  - Add root categories and subcategories with custom icons and sort order.
  - Attach custom dynamic attributes (`text`, `number`, `select`, `boolean`) to any category.
- **User & Seller Verification Management**:
  - Review registered accounts.
  - Toggle `is_verified` seller badges.
  - Activate or deactivate suspended user accounts.
- **Abuse Reports Queue**: Review buyer-flagged listings, mark as resolved, or dismiss reports.
- **Banner Management**: Manage homepage promotional sliders, links, and display order.
- **RBAC (Role-Based Access Control)**: Manage administrative roles, system modules, and fine-grained permissions.

---

## 🏛 System Architecture

```mermaid
flowchart TD
    subgraph Clients["Clients / Frontends"]
        Buyer["React 18 Customer SPA\n(Vite @ Port 5173 / Production Build)"]
        Seller["Seller Portal\n(React 18 Dashboard)"]
        AdminUI["Admin Panel SPA\n(Vue 2 + Blade @ /admin)"]
    end

    subgraph Gateway["Routing & Security"]
        Nginx["Nginx Web Server"]
        WebRoutes["Laravel Web Routes\n(Session Auth)"]
        Sanctum["Laravel Sanctum\n(Bearer Token Auth API)"]
    end

    subgraph Core["Laravel 12 Backend API"]
        AuthController["Api/v1/AuthController"]
        ProductController["Api/v1/ProductController"]
        CategoryController["Api/v1/CategoryController"]
        InquiryController["Api/v1/InquiryController"]
        AdminControllers["Api/v1/Admin/*\n(Moderation, Users, Reports, Categories)"]
    end

    subgraph StorageEngine["Data Persistence"]
        MySQL[("MySQL 8.0 Database\n(pet_mart_db)")]
        DiskStorage[("File / Image Storage\n(public/storage)")]
    end

    Buyer -->|REST API Requests| Sanctum
    Seller -->|REST API Requests| Sanctum
    AdminUI -->|Web Session & API| WebRoutes
    Sanctum --> Core
    WebRoutes --> Core
    Core --> MySQL
    Core --> DiskStorage
```

---

## 💻 Tech Stack

### Backend
- **Framework**: [Laravel 12.x](https://laravel.com)
- **Language**: PHP 8.2+ / 8.3
- **Authentication**:
  - Web: Laravel Session Auth (Admin portal)
  - API: [Laravel Sanctum](https://laravel.com/docs/sanctum) (Personal Access Bearer Tokens)
- **Database**: MySQL 8.0 with Eloquent ORM, Foreign Key constraints, and Soft Deletes
- **Utilities**: `maatwebsite/excel`, `mpdf/mpdf`, `simplesoftwareio/simple-qrcode`, `brian2694/laravel-toastr`

### Customer Frontend (`/frontend/petmart`)
- **Library**: [React 18](https://react.dev)
- **Build Tool**: [Vite 6](https://vitejs.dev)
- **Routing**: [React Router DOM v6](https://reactrouter.com)
- **Icons**: [Lucide React](https://lucide.dev)
- **HTTP Client**: Axios with Bearer token request interceptor

### Admin Panel (`/resources/js`)
- **Framework**: [Vue.js 2.6](https://v2.vuejs.org) & [Vuex](https://vuex.vuejs.org)
- **Routing**: Vue Router 3.x
- **Build Tool**: Laravel Mix 6 / Webpack 5
- **Charts**: ApexCharts (`vue-apexcharts`)
- **Notifications**: SweetAlert2, Toastr

### Infrastructure & DevOps
- **Docker**: Multi-stage production `Dockerfile` (Node 20 -> Composer 2.7 -> PHP 8.3-FPM Alpine)
- **Container Orchestration**: `docker-compose.yml` (App, MySQL 8, phpMyAdmin)
- **Process Manager**: Supervisor (managing PHP-FPM and Nginx inside container)

---

## 📁 Directory Structure

```plaintext
pet-mart/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/v1/              # Public & Customer API Controllers
│   │   │   │   ├── Admin/           # Admin Moderation, Category, User, Report Controllers
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── CategoryController.php
│   │   │   │   ├── InquiryController.php
│   │   │   │   ├── LocationController.php
│   │   │   │   ├── ProductController.php
│   │   │   │   ├── ProductReportController.php
│   │   │   │   ├── ReviewController.php
│   │   │   │   └── WishlistController.php
│   │   │   └── AuthController.php   # Admin Web Session Controller
│   │   ├── Middleware/              # Admin and API Protection Middlewares
│   │   ├── Requests/                # Form Request Validation Rules
│   │   └── Resources/               # API JsonResources (Product, User, Category, etc.)
│   └── Models/                      # Eloquent Data Models
│       ├── AdminModerationLog.php
│       ├── Banner.php
│       ├── Category.php
│       ├── CategoryAttribute.php    # EAV Dynamic specs for categories
│       ├── Inquiry.php              # Chat messages
│       ├── Location.php             # Division, District, Area hierarchy
│       ├── Product.php              # Pet and accessory listings
│       ├── ProductAttribute.php     # Dynamic spec values per listing
│       ├── ProductImage.php
│       ├── ProductReport.php
│       ├── Review.php
│       ├── User.php                 # Admin (1), Seller (2), Buyer (3)
│       └── Wishlist.php
├── database/
│   ├── migrations/                  # Schema definition migrations
│   └── seeders/                     # Seeders with realistic demo data
│       ├── AdminUserSeeder.php      # Default Admin, Seller, Buyer users
│       ├── CategorySeeder.php       # Pet categories & dynamic attributes
│       ├── LocationSeeder.php       # Bangladesh divisions, districts & areas
│       ├── ProductSeeder.php        # Initial pet listings
│       └── DatabaseSeeder.php
├── docker/                          # Nginx, supervisor, and entrypoint scripts
│   ├── default.conf
│   ├── nginx.conf
│   ├── startup.sh                   # Auto-migrates and seeds DB on boot
│   └── supervisord.conf
├── frontend/                        # Customer sites, one folder per website
│   ├── matrimony/                   # Matrimonial site: React 18 + TypeScript + Vite (port 5174)
│   └── petmart/                     # Pet Hub site: React 18 + Vite SPA (port 5173)
│       ├── src/
│       │   ├── components/          # Navbar, Footer, ProductCard, VerifiedBadge
│       │   ├── context/             # AuthContext
│       │   ├── pages/               # Home, Browse, Detail, CreateListing, Dashboard, etc.
│       │   └── services/api.js      # Axios API client configured for Sanctum
│       ├── index.html
│       ├── package.json
│       └── vite.config.js
├── resources/
│   ├── js/                          # Admin Panel Vue 2 SPA source files
│   │   ├── routes/index.js          # Admin route map
│   │   ├── store/                   # Vuex state modules
│   │   └── views/marketplace/       # Moderation, Category, User, Banner views
│   └── views/backend/               # Blade templates serving the Admin SPA
├── routes/
│   ├── api.php                      # Version 1 REST API route definitions
│   └── web.php                      # Admin portal web routes
├── docker-compose.yml
├── Dockerfile
├── package.json                     # Laravel Mix dependencies
└── composer.json                    # PHP dependencies
```

---

## 🗄 Database Schema & Data Models

| Table Name | Primary Purpose |
| :--- | :--- |
| `users` | User credentials, roles, account types (`1=Admin`, `2=Seller`, `3=Buyer`), phone verification, and verified seller badge. |
| `products` | Core listing records: title, price, negotiable flag, listing type (`sell`, `adopt`, `lost`, `found`, `stud_service`), condition (`new`, `used`), moderation status (`pending`, `active`, `sold`, `rejected`), view count. |
| `product_images` | Multi-image support with `is_primary` flag and sort order. |
| `categories` | Hierarchical category tree (Root & Subcategories) with icons and slugs. |
| `category_attributes` | Dynamic schema builder definition: text, number, select options, required flags for specific categories (e.g., Dog Breed, Vaccination). |
| `product_attributes` | EAV value store linking a product to its category attributes. |
| `locations` | Hierarchical Bangladesh location tree: `division` -> `district` -> `area` with English & Bengali (`bn_name`) values. |
| `inquiries` | Direct buyer-to-seller messaging system for listings. |
| `wishlists` | User-saved / bookmarked listings. |
| `reviews` | 1 to 5 star rating and feedback submitted for sellers. |
| `product_reports` | Abuse reports flagged by users with reasons and admin resolution statuses. |
| `admin_moderation_logs` | Audit trail logging which administrator approved or rejected a listing and why. |
| `banners` | Promotional homepage image banners. |

---

## 🔌 REST API Endpoints Overview

All marketplace APIs are prefixed with `/api/v1/`:

### Authentication (`/api/v1/auth`)
| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/auth/register` | Public | Register customer/seller account with phone & password |
| `POST` | `/auth/login` | Public | Login with phone number & password (returns Sanctum Bearer token) |
| `POST` | `/auth/forgot-password` | Public | Request OTP for password reset (Demo OTP: `123456`) |
| `GET` | `/auth/me` | Protected | Fetch current logged-in user profile & location |
| `POST` | `/auth/logout` | Protected | Revoke active access token |

### Public Marketplace (`/api/v1`)
| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/categories` | Public | Fetch all categories with subcategories and dynamic attributes |
| `GET` | `/categories/{slug}` | Public | Fetch specific category details |
| `GET` | `/products` | Public | Search & filter listings (queries: `search`, `category_slug`, `division_id`, `district_id`, `min_price`, `max_price`, `listing_type`, `attributes[key]`, `sort`, `page`) |
| `GET` | `/products/{id_or_slug}` | Public | Get listing details & increment view count |
| `GET` | `/locations` | Public | Get hierarchical list of divisions, districts, and areas |

### Protected User & Seller Operations (`/api/v1`)
| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/products` | Protected | Submit a new listing with photos and specs (enters moderation) |
| `GET` | `/my-listings` | Protected | Retrieve seller's own listings (active, pending, sold) |
| `POST` | `/products/{id}/mark-sold`| Protected | Mark seller's listing as sold |
| `DELETE`| `/products/{id}` | Protected | Delete seller's listing |
| `GET` | `/wishlist` | Protected | Retrieve user's saved wishlist listings |
| `POST` | `/wishlist/toggle` | Protected | Toggle listing in/out of wishlist |
| `GET` | `/inquiries` | Protected | Fetch inquiry chat conversations |
| `POST` | `/inquiries` | Protected | Send message/inquiry to listing seller |
| `POST` | `/reviews` | Protected | Submit rating & review for a completed transaction |
| `POST` | `/products/{id}/report`| Protected | Report a listing for abuse/policy violation |

### Admin Moderation & Management (`/api/v1/admin`)
| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin/dashboard-stats` | Admin | Real-time statistics & ApexCharts series |
| `GET` | `/admin/moderation` | Admin | Fetch listings pending moderation |
| `POST` | `/admin/moderation/{id}/approve` | Admin | Approve listing to make it live |
| `POST` | `/admin/moderation/{id}/reject` | Admin | Reject listing with mandatory reason |
| `GET` | `/admin/categories` | Admin | Category tree with attributes |
| `POST` | `/admin/categories` | Admin | Create category or subcategory |
| `POST` | `/admin/categories/{id}/attributes` | Admin | Add custom dynamic attribute to category |
| `GET` | `/admin/users` | Admin | Paginated user list |
| `POST` | `/admin/users/{id}/toggle-verification` | Admin | Toggle verified seller badge |
| `POST` | `/admin/users/{id}/toggle-status` | Admin | Toggle user active/deactive status |
| `GET` | `/admin/reports` | Admin | Fetch user abuse reports queue |
| `POST` | `/admin/reports/{id}/resolve` | Admin | Mark report as resolved |
| `POST` | `/admin/reports/{id}/dismiss` | Admin | Dismiss report |
| `GET, POST, PUT, DELETE` | `/admin/banners` | Admin | Manage homepage promotional banners |

---

## 🚀 Installation & Local Setup

### System Prerequisites
Ensure your local environment meets the following requirements:
- **PHP**: `^8.2` or `^8.3` (with extensions: `pdo`, `pdo_mysql`, `mbstring`, `gd`, `bcmath`, `xml`, `zip`)
- **Composer**: `^2.x`
- **Node.js**: `^18.x` or `^20.x` & `npm`
- **MySQL**: `^8.0`
- *(Optional)* **Docker & Docker Compose**

---

### Option A: Local Development Setup

#### 1. Clone the Repository
```bash
git clone https://github.com/sebadut-bd/pet-mart.git
cd pet-mart
```

#### 2. Backend Setup (Laravel 12)
```bash
# Install PHP dependencies
composer install

# Configure environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

Open `.env` and configure your local MySQL credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pet_mart_db
DB_USERNAME=root
DB_PASSWORD=your_password
```

Create the database in MySQL:
```sql
CREATE DATABASE pet_mart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Run database migrations and seeders:
```bash
# Migrate tables and populate initial demo data
php artisan migrate --seed

# Create storage symbolic link for uploads
php artisan storage:link
```

#### 3. Build Admin Panel Assets
```bash
# Install root npm dependencies (for Vue 2 Admin Mix)
npm install --legacy-peer-deps

# Build admin assets
npm run dev
# OR for live watch
npm run watch
```

#### 4. Run Laravel Backend Server
```bash
php artisan serve --port=8000
```
Backend API will be accessible at: `http://localhost:8000`  
Admin Login Page: `http://localhost:8000/login`

#### 5. Customer Sites (React)
Open a new terminal for each site.

**Pet Hub**
```bash
cd frontend/petmart
cp .env.example .env   # first time only (API = http://localhost:8000/api/v1)
npm install            # first time only
npm run dev
```
Pet Hub is live at **`http://localhost:5173`**.

**Matrimonial**
```bash
cd frontend/matrimony
npm install            # first time only
npm run dev
```
Matrimonial is live at **`http://localhost:5174`**. No `.env` is needed: Vite forwards `/api` to `http://127.0.0.1:8000`. The SMS login code is written to `storage/logs/laravel.log` (no SMS gateway yet). With `APP_ENV=local` and `OTP_FIXED_CODE` set in `.env`, the login page fills that code in by itself; on a server this never happens. Details: [`frontend/matrimony/README.md`](frontend/matrimony/README.md).

---

### Option B: Docker Compose Setup

Run the entire application stack (MySQL 8, phpMyAdmin, Laravel backend + Admin) with a single command:

```bash
# Build and start all containers in detached mode
docker-compose up -d --build
```

The containerized setup automatically:
1. Waits for MySQL healthcheck to pass on port `3309`.
2. Runs all database migrations (`php artisan migrate --force`).
3. Executes seeders to populate initial marketplace data (`php artisan db:seed --force`).
4. Caches configuration, routes, and views.
5. Boots Nginx and PHP-FPM using Supervisor.

#### Container Access Endpoints:
- **Application & Admin Panel**: [http://localhost:8080](http://localhost:8080)
- **phpMyAdmin**: [http://localhost:8081](http://localhost:8081) *(user and password: the values you set in `.env.docker.db`)*
- **MySQL Direct Port**: `localhost:3309`

To run the customer sites alongside Docker:
```bash
cd frontend/petmart && npm install && npm run dev        # set VITE_API_BASE_URL=http://localhost:8080/api/v1 in frontend/petmart/.env
cd frontend/matrimony && npm install && VITE_DEV_API_TARGET=http://localhost:8080 npm run dev
```

To stop all containers:
```bash
docker-compose down
```

---

## 📏 Platform rules (both websites)

Rules enforced by the API; the customer sites and the admin panel check the same things before sending.

| Topic | Rule | Where |
|---|---|---|
| Phone numbers | Every phone field accepts only an 11-digit Bangladesh mobile number, `01[3-9]XXXXXXXX`. A leading `+88`/`88`, spaces and dashes are accepted and removed. | `App\Rules\BdMobile`; `frontend/matrimony/src/lib/phone.ts`; `frontend/petmart/src/components/ui/PhoneInput.jsx`; admin `v-bd-phone` directive |
| One account per number | `users.phone` is unique. Pet Hub registration refuses a number already registered (with or without `+88`); Matrimonial OTP login with a known number signs in to that account. | `users_phone_unique` index, `AuthController::register` |
| Stored phone format | Login numbers: `+8801XXXXXXXXX`. Other numbers (biodata contact, guardian, payment sender): `01XXXXXXXXX`. | `App\Support\PhoneNumber` |
| Matrimonial profile views | Opening another member's full profile uses one `profile_view` from the plan (Basic 20, Standard 60, Premium 150). No plan or no views left → the Plans page. Own profile and people you already exchanged interest or contact requests with are free. | `AccessPolicy::openProfile` |
| Matrimonial photos | Blurred unless: own profile; viewer has a paid plan (`view_photos`) and the owner allows members; or the two are connected. Owners who choose "accepted interests only" stay private even to paid plans. Locked cards get only a 16 px preview and a reason (`photo_lock`: `login`, `private`, `plan`). | `AccessPolicy::canSeePhotos`, `PhotoPreview` |
| Manual payments | bKash, Nagad, Rocket. The member sends money to the number set in admin, then submits sender number and TrxID (screenshot optional). An admin approves it in Matrimonial → Payments; all payments stay in the `payments` table. | `BillingController`, `ManualPaymentService` |
| Social links | Per website: `facebook_url`, `linkedin_url`, `youtube_url`, `instagram_url` (each must point to its own platform) and `whatsapp_number` (11 digits). Empty ones are hidden in the footer. | `GeneralSettingController`, `lib/socialLinks` in both sites |
| Admin roles and websites | Every admin API route names its permission. A role may also work only on the websites whose menu group it has (Pet Hub = `marketplace`, Matrimonial = `matrimony`), so changing the `X-Site` header cannot open the other website. Roles, admin users, modules and locations are global. Alerts and sidebar counts follow the same rule. | `RequirePermission`, `App\Core\Admin\SiteAccess` |
| Dev login code | `OTP_FIXED_CODE` is used only when `APP_ENV=local`. Never set it on a server. | `OtpService::fixedCode` |

---

## 🔑 Default Demo Credentials

The database seeder (`php artisan db:seed`) creates the following accounts. The seller and buyer are demo accounts and are not created when `APP_ENV=production`. Set `SEED_ADMIN_PASSWORD` and `SEED_DEMO_PASSWORD` in `.env` first; if either is empty, the seeder generates a random password and prints it once. Existing accounts are never changed by the seeder.

| Role | Email / Phone | Password | Access Level |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@petmart.com`<br>`+8801700000000` | `SEED_ADMIN_PASSWORD` | Full access to Admin Panel (`/admin`) & API |
| **Verified Seller** | `seller@petmart.com`<br>`+8801711111111` | `SEED_DEMO_PASSWORD` | Seller Dashboard, Post Listings, Verified Badge |
| **Buyer / Customer** | `buyer@petmart.com`<br>`+8801722222222` | `SEED_DEMO_PASSWORD` | Browse, Inquiries, Wishlist, Reviews |

> **Note**: Admin login via web session is available at `/login`. Seller and Buyer accounts authenticate via the React Frontend or REST API `/api/v1/auth/login`.

**Matrimonial demo members** (development only, each seeder skips itself in production):

| Seeder | Members (log in with OTP) | What it adds |
| :--- | :--- | :--- |
| `MatrimonyDemoSeeder` | `01300000001` – `01300000016` | Cartoon photos, interests, chat, payments, reports, leads. |
| `MatrimonyShowcaseSeeder` | `01300000101` – `01300000118` | Realistic photos for client demos, plus photo and NID queues (pending, approved, rejected). The faces in `database/demo/faces` are AI-generated, not real people. That folder is git-ignored: copy it by hand to another machine first, otherwise the seeder skips itself. NID cards are drawn with a "SPECIMEN · NOT VALID" stamp. |

```bash
php artisan db:seed --class="App\Modules\Matrimony\Database\seeders\MatrimonyShowcaseSeeder"
```

The OTP is written to `storage/logs/laravel.log` in development.

---

## ⚙️ Environment Variables Guide

Key `.env` options for the Laravel API (both websites):

```env
# Application Details
APP_NAME="Pet Hub"
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pet_mart_db
DB_USERNAME=root
DB_PASSWORD=your_password

# Customer sites allowed to call the API (comma separated, exact origins)
FRONTEND_URL=http://localhost:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://localhost:5174

# Local development only: every SMS login code is this value (ignored unless APP_ENV=local). Never set on a server.
OTP_FIXED_CODE=

# Session & Storage
SESSION_DRIVER=file
FILESYSTEM_DISK=public
QUEUE_CONNECTION=sync

# Customer site API addresses (in each site's own .env, fixed at build time)
# frontend/petmart/.env:    VITE_API_BASE_URL=http://localhost:8000/api/v1
# frontend/matrimony/.env:  VITE_API_BASE_URL=   (empty in development; https://api.sebadut.com/api/v1/matrimony in production)
```

---

## 🧪 Testing & Code Quality

Run tests and automated checks:
```bash
# Run PHPUnit tests
php artisan test

# Run code styling check with Laravel Pint
./vendor/bin/pint --test

# Customer sites
cd frontend/petmart && npm run lint
cd frontend/matrimony && npm run typecheck
```

---

## 🤝 Contributing

Contributions make the open-source community a great place to learn, inspire, and create. Any contributions you make are **greatly appreciated**.

1. Fork the Project
2. Create your Feature Branch (`git checkout -b feature/AmazingFeature`)
3. Commit your Changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the Branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

---

## 📄 License

Distributed under the **MIT License**. See `LICENSE` for more information.

---

<p align="center">
  Crafted with ❤️ for pet lovers and breeders.
</p>
