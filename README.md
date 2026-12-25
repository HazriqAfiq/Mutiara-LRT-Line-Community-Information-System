# Penang LRT Mutiara Line – Community Information & Feedback Platform

[![React](https://img.shields.io/badge/React-19-blue.svg)](https://react.dev/)
[![Vite](https://img.shields.io/badge/Vite-8-purple.svg)](https://vite.dev/)
[![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-v4-38B2AC.svg)](https://tailwindcss.com/)
[![Laravel](https://img.shields.io/badge/Laravel-13-red.svg)](https://laravel.com/)
[![MariaDB](https://img.shields.io/badge/MariaDB-10.11-003545.svg)](https://mariadb.org/)

> **CMT322 Web Engineering & Technologies**  
> School of Computer Sciences, Universiti Sains Malaysia (USM)

---

## 📌 Project Overview

The **Penang LRT Mutiara Line Community Information & Feedback Platform** bridges communication between project authorities and local communities impacted by Penang LRT Mutiara Line construction works.

The platform provides:
1. **Public Transit & Civil Work Information**: Construction progress announcements (with phase, milestone, and completion %), station corridors, interactive alignment map (Leaflet), and road closure / detour advisories.
2. **Community Feedback & Complaint System**: Resident registration and stateful Sanctum cookie authentication, complaint & commercial business disruption lodging with private supporting photo uploads, official responses, and live status timeline tracking.
3. **Administrator & Liaison Portal**: Dynamic KPI dashboard charts & monthly trends (Recharts), content management (`announcements`, `road_closures`), atomic complaint investigation responses & status history, user directory governance, and immutable audit report snapshots (`REP-XXXX`) with CSV export.

> **Framework & Port Decisions:**
> - **Laravel 13 (`laravel/framework ^13.17`)** is used in `backend/` instead of the originally proposed Laravel 11 because Composer's security-advisory audit blocks `11.x` installs and PHP `8.3+` / XAMPP MariaDB `10.11` are fully supported on Laravel 13.
> - **Local API Port (`8001` vs `8000`):** On this machine port `8000` is occupied by an unrelated local app (`ReClo`), so local `.env` / `.env.example` / CORS defaults on this workspace can run cleanly on `http://localhost:8001` (or `http://localhost:8000` on a machine where `8000` is free — keep `APP_URL`, `VITE_API_BASE_URL`, `FRONTEND_URL`, and `SANCTUM_STATEFUL_DOMAINS` aligned on the exact same `localhost` hostname).

---

## 🏗️ Architecture & Repository Structure

- **Frontend (`frontend/`)**: React 19 + Vite 8 + Tailwind CSS v4 + Axios SPA with stateful HTTP-only cookie authentication (`withCredentials` + `withXSRFToken`).
- **Backend (`backend/`)**: Laravel 13 + Sanctum SPA cookie authentication + XAMPP MariaDB persistence (`mutiara_lrt_db` for development, isolated `mutiara_lrt_test` for PHPUnit feature tests).
- **Architecture Plan & ERD**: Full screen-to-API table, Mermaid ERD, sample payloads, and implementation checklist live in [PART_B_PLAN.md](docs/PART_B_PLAN.md).

```text
Mutiara-LRT-Line-Community-Information-System/
├── backend/                      # Laravel 13 REST API + Sanctum + MariaDB migrations/seeders
│   ├── app/
│   │   ├── Http/Controllers/Api/ # Auth, User, Announcement, RoadClosure, Map, Feedback, Dashboard, Report
│   │   ├── Http/Middleware/      # EnsureUserIsActive, EnsureUserIsAdmin
│   │   ├── Http/Requests/        # Validation Form Requests (incl. photo upload & paired coords)
│   │   ├── Http/Resources/       # Canonical JSON API Resources
│   │   ├── Models/               # Eloquent models & relationships
│   │   └── Policies/             # FeedbackPolicy & SupportingPhotoPolicy
│   ├── database/
│   │   ├── migrations/           # MariaDB schema (users, roles, announcements, road_closures, map, feedback, reports)
│   │   └── seeders/              # Repeatable non-destructive baseline MariaDB seeders
│   ├── routes/api.php            # 39 API endpoints (sanctum stateful SPA)
│   └── tests/Feature/            # PHPUnit tests targeting mutiara_lrt_test
├── docs/PART_B_PLAN.md           # Part B design plan, Screen-to-API matrix & Mermaid ERD
└── frontend/                     # React 19 + Vite 8 + Tailwind CSS v4 SPA
    ├── src/
    │   ├── context/AuthContext.jsx
    │   ├── pages/                # public/, auth/, user/, admin/
    │   ├── routes/               # AppRoutes, ProtectedRoute
    │   └── services/             # Axios API client & domain service adapters
    └── .env.example
```

---

## 👥 API Endpoints Summary

| Domain | Endpoints | Access |
| :--- | :--- | :--- |
| **Sanctum / Auth** | `GET /sanctum/csrf-cookie`, `POST /api/login` (rate-limited), `POST /api/register`, `POST /api/logout`, `GET /api/user`, `PUT /api/user/profile` | Public / `auth:sanctum` + `active` |
| **Admin Users** | `GET /api/users`, `GET /api/users/{id}`, `PUT /api/users/{id}`, `PATCH /api/users/{id}/role`, `DELETE /api/users/{id}`, `GET /api/users/{id}/feedback-count` | Admin |
| **Notices & Closures** | `GET/POST/PUT/DELETE /api/announcements(/{id})`, `GET/POST/PUT/DELETE /api/road-closures(/{id})` | Public read (published) / Admin write |
| **Interactive Map** | `GET /api/stations`, `GET /api/construction-zones`, `GET /api/map/locations`, `GET /api/map/polyline` | Public |
| **Feedback & Photos** | `GET /api/my-feedback`, `POST /api/feedback`, `GET /api/feedback/{id}`, `GET /api/feedback/{id}/responses`, `GET /api/supporting-photos/{photoId}` | Owner or Admin |
| **Admin Triage & Reports** | `GET /api/feedback`, `POST /api/feedback/{id}/responses`, `PATCH /api/feedback/{id}/status`, `PUT /api/feedback-responses/{responseId}`, `GET /api/dashboard`, `GET /api/admin/dashboard`, `GET/POST /api/reports`, `GET /api/reports/{reportId}` | User (`dashboard`) / Admin |

---

## 🔑 Local Demo Accounts (Development Only)

Passwords are read from local `.env` variables during development seeding (`DEMO_ADMIN_PASSWORD`, `DEMO_USER_PASSWORD`, `DEMO_LEGACY_USER_PASSWORD` in `backend/.env` only; never commit `.env`). Default `.env.example` demo setup uses:

| Role | Email | Default Local Password | Route |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@demo.test` | Configured in `backend/.env` (`DEMO_ADMIN_PASSWORD`) | `/admin/dashboard` |
| **Resident / Business User** | `user@demo.test` | Configured in `backend/.env` (`DEMO_USER_PASSWORD`) | `/dashboard` |
| **Community User** | `norzahira@example.com` / `weiming@example.com` | Configured in `backend/.env` (`DEMO_LEGACY_USER_PASSWORD`) | `/dashboard` |

---

## 🚀 Windows PowerShell Setup Guide (Clean Checkout)

### 1. Prerequisites
- **XAMPP** (MariaDB `10.11+` / MySQL + PHP `8.3+` with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`)
- **Composer** (`2.7+`)
- **Node.js** (`18+` / `24+`) & **npm**

### 2. Start XAMPP MariaDB & Create Databases
Start **MySQL** in the **XAMPP Control Panel** (optionally start **Apache** if you want phpMyAdmin at `http://localhost/phpmyadmin`). Verify or create both schemas in phpMyAdmin SQL tab or MariaDB CLI:

```sql
CREATE DATABASE IF NOT EXISTS `mutiara_lrt_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS `mutiara_lrt_test`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

*(Never serve this repository directly through Apache `htdocs`; run Laravel Artisan and Vite in dedicated terminals so routes, cookies, and HMR behave identically across teammates.)*

### 3. Configure Backend (`backend/`)
From the repository root in PowerShell:

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Edit `backend\.env` and verify:
- `APP_URL=http://localhost:8001` (or `http://localhost:8000` if port `8000` is free)
- `FRONTEND_URL=http://localhost:5173`
- `SANCTUM_STATEFUL_DOMAINS=localhost:5173`
- `DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=mutiara_lrt_db`
- `DB_USERNAME` / `DB_PASSWORD` matching your local XAMPP MariaDB account (prefer a dedicated DB user over root)
- Local `DEMO_ADMIN_PASSWORD`, `DEMO_USER_PASSWORD`, `DEMO_LEGACY_USER_PASSWORD` for baseline seeding
- Leave `SESSION_DOMAIN` unset (`# SESSION_DOMAIN=null`) for host-only `localhost` cookies

Check database connection, apply migrations, and seed the baseline dataset (`4` users, `4` announcements, `3` road closures, `10` feedback records, `4` responses, `16` stations, `4` construction zones, `16` route polyline points):

```powershell
php artisan migrate --seed
php artisan migrate:status
```

### 4. Configure Frontend (`frontend/`)
Open or switch to `frontend/`:

```powershell
cd ..\frontend
npm install
Copy-Item .env.example .env
```

Verify `frontend\.env` points at your Laravel port:

```env
VITE_API_BASE_URL=http://localhost:8001/api
```

### 5. Run Both Servers (Two Separate PowerShell Terminals)

**Terminal 1 — Laravel API (`localhost:8001`):**
```powershell
cd backend
php artisan serve --host=localhost --port=8001
```

**Terminal 2 — Vite React SPA (`localhost:5173`):**
```powershell
cd frontend
npm run dev -- --host localhost --port 5173
```

Open **`http://localhost:5173`** in Chrome or Edge. Always use `localhost` (not mixed `127.0.0.1` vs `localhost`) so browser session & XSRF cookies align cleanly.

---

## ✅ Running Verification Checks

```powershell
# Backend isolated MariaDB feature tests (uses mutiara_lrt_test, never mutiara_lrt_db)
cd backend
php artisan test
php artisan route:list --path=api
php artisan migrate:status

# Frontend lint & production bundle
cd ..\frontend
npm run lint
npm run build
```

---

## 🛠️ Troubleshooting (Windows & XAMPP)

- **Port `8000` Already in Use:** Check `Get-NetTCPConnection -LocalPort 8000`. If another service uses `8000`, run Artisan on `--port=8001` and keep `APP_URL=http://localhost:8001` in `backend\.env` and `VITE_API_BASE_URL=http://localhost:8001/api` in `frontend\.env`.
- **Multiple PHP Versions on PATH:** Run `where.exe php`, `php -v`, and `php --ini` in PowerShell. Ensure XAMPP's PHP (with `extension=pdo_mysql` and `extension=fileinfo` enabled) and Composer agree, and check `upload_max_filesize` / `post_max_size` >= `5M` (`40M` default in XAMPP).
- **Windows Path Length (`260` char `MAX_PATH`) during `composer install`:** Clone into a short path (e.g., `C:\Projects\mutiara-lrt`) or enable Windows LongPaths so deep test-runner archives (`phpunit/phpunit`, `mockery/mockery`) unpack without missing files.
- **419 CSRF Token Mismatch / Cookie Errors:** Ensure both apps use the exact same `localhost` hostname (`http://localhost:5173` and `http://localhost:8001`), `SESSION_DOMAIN` is unset/empty, `SANCTUM_STATEFUL_DOMAINS=localhost:5173`, and `FRONTEND_URL=http://localhost:5173` in `backend\.env`. Clear site cookies and hard reload.
- **Photo Upload Fails (`413` / `422`):** Supporting evidence accepts `.jpg`, `.jpeg`, `.png`, `.webp` up to `5 MiB`. Ensure `backend\storage\app\private\feedback_photos` is writable and XAMPP `php.ini` allows >= `5M` uploads.

---

## ⚖️ Academic Disclaimer
*This web application is an academic simulation project developed strictly for **CMT322 Web Engineering & Technologies** at Universiti Sains Malaysia. All project data, announcements, road closure notices, and liaison personnel are simulated for educational evaluation.*
