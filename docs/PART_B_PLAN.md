# MutiaraLine Update — CMT322 Part B Implementation Plan

**Project:** Penang LRT Mutiara Line Community Information & Public Feedback System  
**Target Stack:** React 19 + Vite 8 + Tailwind CSS v4 (Frontend) · Laravel 13 + Sanctum SPA Cookies (Backend) · XAMPP MariaDB 10.11.20 (Database)  
**Plan Created:** 2026-12-22

---

## Checklist

- [x] **Phase 0:** Read-only repository, mocks, services, and Windows/XAMPP environment inspection
- [x] **Phase 1:** Scaffold Laravel 13 in `backend/`, verify Composer lockfile, resolve port `8000` conflict (`8001` due to `ReClo`), and configure `.env` + `.env.example`
- [x] **Phase 2:** Create/verify `mutiara_lrt_db` & `mutiara_lrt_test` in XAMPP MariaDB, author migrations (canonical snake_case schema), and seed baseline data from `frontend/src/mocks/`
- [x] **Phase 3:** Implement Sanctum SPA cookie auth + Module 1 (`AuthController`, `UserController`, RBAC middleware, rate limiting, `AuthContext` async `GET /api/user`, `RegisterPage` `password_confirmation`)
- [x] **Phase 4:** Implement Module 2 (`AnnouncementController`, `RoadClosureController`, `MapController`, construction progress fields, coordinate validation, draft isolation)
- [x] **Phase 5:** Implement Module 3 (`FeedbackController`, DB-backed `FB-XXXX` references, `FormData` upload to private storage + `supporting_photos` metadata + authorized photo route, category reconciliation)
- [x] **Phase 6:** Implement Module 4 (`ManageFeedbackPage` filters + submitter payload, atomic reply + status + `feedback_status_histories` transaction, `DashboardController`, `ReportController` immutable snapshots + safe CSV)
- [x] **Phase 7:** Run PHPUnit feature tests (`mutiara_lrt_test`), `php artisan route:list`, `php artisan migrate:status`, `npm run lint`, `npm run build`, and live dual-server HTTP/cookie-jar E2E verification across restart (note: interactive Chrome DevTools session requires user to enable `chrome://inspect/#remote-debugging`)
- [x] **Phase 8:** Update `README.md`, finalize `docs/PART_B_PLAN.md`, and verify clean handover

---

## 1. Environment & Compatibility Inspection Findings

| Tool / Check | Observed Output | Action / Decision |
| :--- | :--- | :--- |
| **PHP (PATH)** | `C:\xampp\php\php.exe` — **PHP 8.6.1** (`C:\xampp\php\php.ini`), `upload_max_filesize=40M`, `post_max_size=40M`, `pdo_mysql=OK` | Meets upload (>=5 MiB) and MySQL PDO requirements. Note: `zip` extension is not loaded under XAMPP `php.ini`, so `Phar`/fallback is used or `C:\php\composer.bat` (`PHP 8.3.36`) handles archives cleanly. |
| **Secondary PHP** | `C:\php\php.exe` — **PHP 8.3.36** (`C:\php\composer.bat` invokes `C:\php\php.exe`) | Compatible with Laravel 12/13; we will run Artisan with `C:\xampp\php\php.exe` (`php`) and verify `php "C:\php\composer.phar"` works directly under XAMPP PHP too. |
| **Composer** | `Composer version 2.11.2`, Packagist HTTPS OK (`diagnose` checked under `C:\xampp\php\php.exe`) | Functional; note Composer 2.11 security advisory blocking blocks `laravel/framework:^11.0`. |
| **Framework Choice** | `README.md` proposed Laravel 11; Composer rejects `11.x` due to security advisories (`PKSA-*`) | **Decision:** Use **Laravel 13** (`laravel/laravel:^13.0`, compatible with PHP 8.3–8.6). Will document this update in `README.md`. |
| **XAMPP Database** | `C:\xampp\mysql\bin\mysqld.exe` — **MariaDB 10.11.20**; Windows `MySQL80` service is `Stopped`; port `3306` currently closed (`ERROR 2002`) | Use `DB_CONNECTION=mariadb`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=mutiara_lrt_db`. Requires XAMPP MariaDB started on `3306`. |
| **Node / Vite** | `node v24.20.0`, `npm 11.19.0`, React `19.3.1`, Vite `8.3.4`, Tailwind `4.3.3`, Axios `1.20.0` | Baseline `npm run build` passes (`2.38s`); `npm run lint` reports `0 errors, 97 warnings` (pre-existing unused imports / hook warnings). |
| **Port Conflict** | **`127.0.0.1:8000` is OCCUPIED** by an unrelated project (`ReClo`, PIDs `5316` & `33460`). `5173` & `3306` are free. | Do **not** terminate `ReClo`. Configure our Laravel server on **`http://localhost:8001`** (aligned across `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, `VITE_API_BASE_URL`, `docs`, and `README.md`), or switch back to `8000` if `ReClo` is stopped later. |
| **Git State** | Branch `main` synced with `origin/main`; only `backend/.gitkeep` has a trivial unstaged typo (`Backend` -> `Backends`). | Restore `backend/.gitkeep` cleanly or remove safely during Laravel scaffold, keep `frontend/` commits untouched, and keep all Part B work local (no push). |

---

## 2. Frontend Source & Gap Audit

### Direct Mock Imports & Browser Storage Outside `services/`
- **Mock imports outside `services/`:** None (`git grep mocks/` confirmed only `announcementService.js`, `authService.js`, `feedbackService.js`, `mapService.js`, `roadClosureService.js`, `userService.js` import `../mocks/*`).
- **`localStorage` / `sessionStorage` outside `services/`:**
  - `frontend/src/context/AuthContext.jsx` & `frontend/src/routes/ProtectedRoute.jsx`: `sessionStorage` key `mutiara_logging_out` used to redirect to `/` instead of `/login` immediately after manual sign-out. Kept only as transient UI navigation flag; session persistence moves completely out of `localStorage` into Sanctum HttpOnly cookies + async `GET /api/user`.
  - All `localStorage` stores (`mutiara_*_store*`, `mutiara_auth_user`, `auth_token`) will be removed from `services/` and `api.js`.

### Identified Scope & Contract Gaps
1. **Sanctum Auth Switch (`api.js`, `authService.js`, `AuthContext.jsx`)**:
   - Currently `api.js` uses Bearer `auth_token` from `localStorage` and redirects unconditionally on `401` (breaking guest `GET /api/user` boot check and login error banners). Must switch to stateful Sanctum cookies (`withCredentials: true`, `withXSRFToken: true`), `GET /sanctum/csrf-cookie` at server root (without `/api`), and handle `401`/`403`/`419`/`422` without redirect loops.
   - `AuthContext.jsx` currently reads `localStorage` synchronously; must call `GET /api/user` on mount with `loading = true` until resolved, treating a `401` silently as guest (`user = null`).
   - `RegisterPage.jsx` validates `confirmPassword` in UI state but omits `password_confirmation` from the `register()` payload.
   - `authService.js` must remove `email.includes('admin')` auto-escalation and demo fallback passwords.
2. **Construction Progress Scope (`announcements`, `AnnouncementFormPage.jsx`, `AnnouncementCard.jsx`, `AnnouncementDetailsPage.jsx`)**:
   - Current schema/forms only store `category = 'Construction Progress'` without explicit `phase`, `milestone`, or `progress_percentage`. We will add nullable `phase`, `milestone`, and `progress_percentage` (0–100) columns to `announcements`, expose them conditionally when category is `Construction Progress`, and display a clean progress indicator on details/cards.
3. **Feedback Category Reconciliation (`SubmitFeedbackPage.jsx`, `ManageFeedbackPage.jsx`, `statusUtils.js`)**:
   - `SubmitFeedbackPage.jsx` sends `complaintCategory` values (`Dust & Air Quality`, `Pedestrian Safety & Crossings`, `Traffic Disruption & Road Access`, `Ground Vibration & Shaking`, `General Resident Concern`, `Construction Noise`) whereas `MOCK_FEEDBACK`, `ManageFeedbackPage.jsx`, `statusUtils.js`, and dashboard charts use the 6 canonical categories (`Construction Noise`, `Road Access`, `Pedestrian Safety`, `Traffic Disruption`, `Business Access`, `Other`).
   - **Fix:** Normalize `complaintCategory` cleanly on both adapter and backend into canonical `category` while preserving the granular `complaint_category` field (so every submission maps cleanly into filters and Recharts without falling out of sync).
4. **Photo Uploads & Private Storage (`SubmitFeedbackPage.jsx`, `feedbackService.js`, `FeedbackDetailsPage.jsx`, `AdminFeedbackDetailsPage.jsx`)**:
   - `SubmitFeedbackPage.jsx` currently passes blob `imagePreview` as `attachment_url` and ignores `imageFile`. Must send `imageFile` via `FormData` without overriding `Content-Type`, store files on private storage (`storage/app/private/feedback_photos/`) with randomized filenames + `supporting_photos` DB metadata, and serve via authorized `GET /api/supporting-photos/{photo}` returning binary file stream (`photo_url` / `attachment_url` pointing to API route).
5. **Admin Feedback Search, Atomic Reply & History (`ManageFeedbackPage.jsx`, `AdminFeedbackDetailsPage.jsx`, `FeedbackTimeline.jsx`)**:
   - `ManageFeedbackPage.jsx` currently loads the full `/api/users` directory and filters client-side, missing `location` and `date_from`/`date_to` filters. Update `GET /api/feedback` to support `search` (ref, title, description, location, submitter name/email), `category`, `status`, `location`, `date_from`, `date_to`, return `user` summary (`id`, `name`, `email`) + summary counts (`counts`) directly without calling `getUsers()`.
   - `AdminFeedbackDetailsPage.jsx` currently makes two sequential calls (`addFeedbackResponse` + `updateFeedbackStatus`). Replace with a single atomic `POST /api/feedback/{id}/responses` inside `DB::transaction` that inserts `feedback_responses`, optionally updates `feedback.status`, and logs `feedback_status_histories`. Keep standalone `PATCH /api/feedback/{id}/status` and `PUT /api/feedback-responses/{response}` with full transaction + history logging.
   - `FeedbackTimeline.jsx` should display actual stage timestamps from `status_histories` when available, falling back to `created_at` / `updated_at`.
6. **Dashboards & Immutable Audit Reports (`AdminDashboard.jsx`, `dashboardService.js`, `reportService.js`)**:
   - `AdminDashboard.jsx` currently calls `getUsers()` just for `recentFeedback` submitter names and lacks monthly trend visualization. `GET /api/admin/dashboard` will return submitter summary on `recentFeedback`, `resolutionRate`, and `monthlyTrends` from DB records.
   - Add persisted `feedback_reports` (`GET /api/reports`, `POST /api/reports`, `GET /api/reports/{report}`) storing immutable metrics JSON snapshots (`REP-0001`), plus safe RFC-4180 CSV escaping & spreadsheet formula guard in `exportReportCSV()`.

---

## 3. Screen / Action to Backend API Mapping

| Screen / Action | Service Function | HTTP & Route | Role / Ownership | Request Input | Returned Fields | Errors | Tables | Verification Test |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| CSRF Init (guest auth forms) | `ensureCsrfCookie()` (`authService.js` / `api.js`) | `GET /sanctum/csrf-cookie` | Public (web/Sanctum) | None | `204 No Content` + `XSRF-TOKEN` cookie | Network / 500 | `sessions` | `AuthFlowTest` |
| `/register` submit | `register(data)` (`authService.js`) | `POST /api/register` | Guest / Public | `name`, `email`, `phone`, `communityType`, `password`, `password_confirmation` | Safe `User` object (`role: 'user'`) | `422` validation / duplicate email | `users`, `roles` | `test_duplicate_email_and_role_enforcement` |
| `/login` submit | `login(credentials)` (`authService.js`) | `POST /api/login` | Public (throttled) | `email`, `password` | Safe `User` object + regenerated session | `401` bad creds, `403` suspended, `422`, `429` throttle | `users`, `sessions` | `test_login_blocks_inactive_and_regenerates_session` |
| App boot session restore | `getCurrentUser()` (`authService.js`) | `GET /api/user` | Authenticated (`auth:sanctum`) | Session cookie | Safe `User` object | `401` (handled quietly as guest) | `users`, `sessions` | `test_guest_gets_401_and_active_user_loads` |
| Navbar / Layout sign-out | `logout()` (`authService.js`) | `POST /api/logout` | Authenticated | Session cookie | `{ message }` | `401` | `sessions` | `test_logout_invalidates_session` |
| `/profile` update | `updateProfile(data)` (`authService.js`) | `PUT /api/user/profile` | Authenticated (self) | `name`, `phone`, `communityType` | Updated `User` object | `401`, `422` | `users` | `test_user_updates_own_profile_without_role_escalation` |
| `/admin/users` list | `getUsers()` (`userService.js`) | `GET /api/users` | Admin only | Optional `search`, `role`, `status` | Array of safe `User` objects + `feedback_count` | `401`, `403` | `users`, `feedback` | `test_non_admin_denied_user_directory` |
| `/admin/users` status toggle | `updateProfile(id, data)` (`userService.js`) | `PUT /api/users/{id}` | Admin only | `is_active` (and optional profile fields) | Updated `User` object | `403`, `404`, `422` (self/last-admin guard) | `users`, `sessions` | `test_admin_cannot_suspend_self_or_last_admin` |
| `/admin/users` role assign | `assignRole(id, role)` (`userService.js`) | `PATCH /api/users/{id}/role` | Admin only | `role` (`admin` \| `user`) | Updated `User` object | `403`, `404`, `422` (self/last-admin guard) | `users`, `roles` | `test_admin_cannot_demote_last_admin` |
| `/admin/users` delete | `deleteUser(id)` (`userService.js`) | `DELETE /api/users/{id}` | Admin only | `id` | `{ message }` (or deleted summary) | `403`, `404`, `422` | `users` | `test_admin_delete_user_guards_self_and_last_admin` |
| `/`, `/announcements` list | `getAnnouncements(filters)` | `GET /api/announcements` | Public (admin sees drafts via `?include_all=1`) | `search`, `category`, `status` | Array of `Announcement` (`published` only for public) | `422` | `announcements` | `test_public_cannot_view_draft_announcements` |
| `/announcements/:id` view | `getAnnouncement(id)` | `GET /api/announcements/{id}` | Public (`published`), Admin (any) | `id` | `Announcement` object | `404` for drafts to non-admin | `announcements` | `test_public_direct_url_draft_returns_404` |
| `/admin/announcements/*` | `createAnnouncement`, `updateAnnouncement`, `deleteAnnouncement` | `POST /api/announcements`, `PUT/DELETE /api/announcements/{id}` | Admin only | `title`, `category`, `location`, `description`, `start_date`, `end_date`, `status`, `phase`, `milestone`, `progress_percentage` | Created/updated `Announcement` or `{ message }` | `401`, `403`, `404`, `422` | `announcements` | `test_admin_can_publish_unpublish_delete_announcement` |
| `/`, `/road-closures`, `/:id` | `getRoadClosures`, `getRoadClosure` | `GET /api/road-closures`, `GET /api/road-closures/{id}` | Public | `search`, `status`, `location` | Array / single `RoadClosure` (numeric coords or `null`) | `404` | `road_closures` | `test_road_closures_list_includes_non_coordinate_items` |
| `/admin/road-closures/*` | `createRoadClosure`, `updateRoadClosure`, `deleteRoadClosure` | `POST /api/road-closures`, `PUT/DELETE /api/road-closures/{id}` | Admin only | `title`, `road_name`, `location`, `latitude`, `longitude`, `status`, `start_date`, `end_date`, `description`, `alternative_route`, `pedestrian_access` | Created/updated `RoadClosure` or `{ message }` | `403`, `422` (paired coords) | `road_closures` | `test_paired_coordinates_validation` |
| Interactive Map (`/`) | `getStations`, `getConstructionZones`, `getMapLocations`, `getRoutePolyline` (`mapService.js`) | `GET /api/stations`, `GET /api/construction-zones`, `GET /api/map/locations`, `GET /api/map/polyline` | Public | None | Arrays of map locations (with numeric `latitude`/`longitude`) & ordered `[lat, lng]` array | `500` | `stations`, `construction_zones`, `route_points`, `road_closures` | `test_map_locations_include_valid_closures_and_omit_null_coords` |
| `/feedback/new` submit | `reportComplaint`, `reportBusinessDisruption`, `createFeedback` | `POST /api/feedback` | Authenticated user | `FormData`: `title`, `feedbackType`, `complaintCategory`/`businessName`+`disruptionType`, `location`, `description`, optional `attachment` file | Created `Feedback` (`FB-XXXX`, `status: 'pending'`, `attachment_url`, `status_histories`) | `401`, `422` (bad mime / >5MiB / conditional fields) | `feedback`, `supporting_photos`, `feedback_status_histories` | `test_submit_feedback_with_photo_and_reject_invalid_upload` |
| `/my-feedback` list | `getMyFeedback()` (`feedbackService.js`) | `GET /api/my-feedback` | Authenticated owner | Optional `search`, `status` | Array of owner's `Feedback` | `401` | `feedback` | `test_user_only_sees_own_feedback` |
| `/my-feedback/:id`, `/admin/feedback/:id` | `getFeedback(id)`, `getFeedbackResponses(id)` | `GET /api/feedback/{id}`, `GET /api/feedback/{id}/responses` | Owner OR Admin | `id` | `Feedback` with `responses`, `supporting_photo`, `status_histories`, `user` | `401`, `403` (other community user), `404` | `feedback`, `feedback_responses`, `supporting_photos`, `feedback_status_histories` | `test_other_user_denied_feedback_and_photo` |
| Photo Preview / Download | Browser `<img src>` / download link | `GET /api/supporting-photos/{id}` | Owner OR Admin | Session cookie | Binary image stream | `401`, `403`, `404` | `supporting_photos`, `feedback` | `test_authorized_photo_retrieval_after_reload` |
| `/admin/feedback` list | `getAllFeedback(filters)` | `GET /api/feedback` | Admin only | `search`, `category`, `status`, `location`, `date_from`, `date_to` | `{ items, counts }` or array + meta (kept compatible: array returned in `response.data`, counts via `getAllFeedbackWithMeta` or response headers/dedicated helper — see Section 5!) | `401`, `403` | `feedback`, `users` | `test_admin_feedback_filters_by_ref_submitter_location_dates` |
| `/admin/feedback/:id` atomic reply | `addFeedbackResponse(id, msg, admin, actionTaken, status)` | `POST /api/feedback/{id}/responses` | Admin only | `message`, `actionTaken`, optional `status` | `{ response, feedback }` (adapter exposes clean shape) | `403`, `404`, `422`, `500` (rollback verified) | `feedback_responses`, `feedback`, `feedback_status_histories` | `test_atomic_reply_status_rollback_and_single_history_entry` |
| `/admin/feedback/:id` status/edit | `updateFeedbackStatus`, `updateFeedbackResponse` | `PATCH /api/feedback/{id}/status`, `PUT /api/feedback-responses/{id}` | Admin only | `status` or `message` + `actionTaken` | Updated `Feedback` / `FeedbackResponse` | `403`, `404`, `422` | `feedback`, `feedback_status_histories`, `feedback_responses` | `test_standalone_status_transition_and_edit_reply` |
| `/dashboard`, `/admin/dashboard` | `getUserDashboardStats`, `getAdminDashboardStats` | `GET /api/dashboard`, `GET /api/admin/dashboard` | User / Admin | None | Live counts, charts, `monthlyTrends`, `resolutionRate`, `recentFeedback` (with submitter), `recentAnnouncements` | `401`, `403` | `feedback`, `announcements`, `road_closures`, `users` | `test_seeded_dashboard_counts_and_transition_accuracy` |
| `/admin/dashboard` Reports | `generateReport`, `getReports`, `viewReport`, `exportReportCSV` | `POST /api/reports`, `GET /api/reports`, `GET /api/reports/{id}` | Admin only | `title`, `notes` | Immutable `FeedbackReport` snapshot (`REP-XXXX`) | `401`, `403`, `404` | `feedback_reports`, `feedback` | `test_report_snapshot_remains_immutable_after_new_feedback` |

---

## 4. Database Schema, Mermaid ERD & Migration Order

### Canonical Tables & Design Decisions
- **Date/Time Convention:** DB timestamps (`created_at`, `updated_at`, `changed_at`) stored in UTC and serialized as ISO-8601; calendar schedules (`start_date`, `end_date`) stored as `DATE` (`YYYY-MM-DD`). Report summaries use `Asia/Kuala_Lumpur` (`+08:00`) labels when displaying/grouping local reporting periods.
- **Canonical Columns & Aliases:** Database uses strict `snake_case` columns. Eloquent API Resources serialize both canonical `snake_case` fields and expected frontend camelCase aliases (`feedbackType`, `communityType`, `reference_number`, `actionTaken`, `businessName`, `disruptionType`, `complaintCategory`, `reportId`, `generatedDate`, etc.).
- **`roles` + `users.role_id`:** Normalized `roles` table (`1: admin`, `2: user`) referenced by `users.role_id` (`restrictOnDelete`).

### Mermaid ERD

```mermaid
erDiagram
    roles {
        bigint id PK
        string slug UK
        string name
        string description "nullable"
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        bigint role_id FK "default 2"
        string community_type "nullable, default Resident"
        string phone "nullable"
        text address "nullable"
        boolean is_active "default true, indexed"
        rememberToken remember_token
        timestamp created_at
        timestamp updated_at
    }

    announcements {
        bigint id PK
        string title
        text description
        string category "indexed"
        string location
        date start_date "nullable"
        date end_date "nullable"
        string status "default published, indexed"
        string image_url "nullable"
        string phase "nullable"
        string milestone "nullable"
        tinyint progress_percentage "nullable, unsigned"
        bigint created_by FK "nullable, nullOnDelete"
        timestamp created_at
        timestamp updated_at
    }

    road_closures {
        bigint id PK
        string title
        string road_name
        string location
        decimal latitude "10,7 nullable"
        decimal longitude "10,7 nullable"
        text description
        date start_date "nullable"
        date end_date "nullable"
        text alternative_route "nullable"
        text pedestrian_access "nullable"
        string status "default scheduled, indexed"
        bigint created_by FK "nullable, nullOnDelete"
        timestamp created_at
        timestamp updated_at
    }

    stations {
        bigint id PK
        string code UK
        string name
        string zone
        string location
        decimal latitude "10,7"
        decimal longitude "10,7"
        text description
        string status "default Gazetted Alignment"
        string interchange "nullable"
        int sort_order "unsigned, indexed"
        timestamp created_at
        timestamp updated_at
    }

    construction_zones {
        bigint id PK
        string code UK
        string name
        string zone
        string location
        decimal latitude "10,7"
        decimal longitude "10,7"
        text description
        string period
        string status
        string contractor "nullable"
        text safety_notice "nullable"
        timestamp created_at
        timestamp updated_at
    }

    route_points {
        bigint id PK
        int sequence_order UK "unsigned"
        decimal latitude "10,7"
        decimal longitude "10,7"
        string label "nullable"
        timestamp created_at
        timestamp updated_at
    }

    feedback {
        bigint id PK
        string reference_number UK "FB-0001"
        bigint user_id FK "cascadeOnDelete"
        string title
        string category "indexed"
        string feedback_type "default complaint, indexed"
        string complaint_category "nullable"
        string business_name "nullable"
        string disruption_type "nullable"
        string location
        text description
        string status "default pending, indexed"
        timestamp created_at "indexed"
        timestamp updated_at
    }

    supporting_photos {
        bigint id PK
        bigint feedback_id FK "cascadeOnDelete"
        string disk "default local"
        string file_path UK
        string original_name
        string mime_type
        bigint file_size "unsigned"
        timestamp created_at
        timestamp updated_at
    }

    feedback_responses {
        bigint id PK
        bigint feedback_id FK "cascadeOnDelete"
        bigint admin_id FK "nullable, nullOnDelete"
        string admin_name
        text message
        text action_taken "nullable"
        timestamp created_at
        timestamp updated_at
    }

    feedback_status_histories {
        bigint id PK
        bigint feedback_id FK "cascadeOnDelete"
        string from_status "nullable"
        string to_status "indexed"
        bigint changed_by FK "nullable, nullOnDelete"
        text note "nullable"
        timestamp changed_at "indexed"
        timestamp created_at
        timestamp updated_at
    }

    feedback_reports {
        bigint id PK
        string report_id UK "REP-0001"
        string title
        bigint generated_by FK "nullable, nullOnDelete"
        string generated_by_name
        int total_feedback "unsigned"
        int resolved_feedback "unsigned"
        int pending_feedback "unsigned"
        int in_progress_feedback "unsigned"
        int business_feedback_count "unsigned"
        int resident_complaint_count "unsigned"
        tinyint resolution_rate "unsigned"
        json snapshot_data
        text notes "nullable"
        timestamp generated_at "indexed"
        timestamp created_at
        timestamp updated_at
    }

    roles ||--o{ users : "assigns"
    users ||--o{ announcements : "publishes"
    users ||--o{ road_closures : "creates"
    users ||--o{ feedback : "submits"
    feedback ||--o{ supporting_photos : "attaches"
    feedback ||--o{ feedback_responses : "receives"
    users ||--o{ feedback_responses : "writes"
    feedback ||--o{ feedback_status_histories : "tracks"
    users ||--o{ feedback_status_histories : "changes"
    users ||--o{ feedback_reports : "generates"
```

### Migration Order
1. `0001_01_01_000000_create_users_table` (`roles`, `users`, `password_reset_tokens`, `sessions`)
2. `0001_01_01_000001_create_cache_table` & `0001_01_01_000002_create_jobs_table` (framework defaults)
3. `create_personal_access_tokens_table` (Sanctum)
4. `create_announcements_table`
5. `create_road_closures_table`
6. `create_stations_table`, `create_construction_zones_table`, `create_route_points_table`
7. `create_feedback_table`
8. `create_supporting_photos_table`
9. `create_feedback_responses_table`
10. `create_feedback_status_histories_table`
11. `create_feedback_reports_table`

*(Deletion rules: `users` deleted by admin -> `feedback` cascades, while `announcements.created_by`, `road_closures.created_by`, `feedback_responses.admin_id`, `feedback_status_histories.changed_by`, `feedback_reports.generated_by` use `nullOnDelete` so institutional records remain intact; `supporting_photos` rows and stored files are cleaned up on deletion/failure.)*

---

## 5. Example Requests & Responses

### A. Registration (`POST /api/register`)
**Request:**
```json
{
  "name": "Nurul Aina",
  "email": "aina@example.com",
  "phone": "012-3456789",
  "communityType": "Commuter",
  "password": "Password123!",
  "password_confirmation": "Password123!"
}
```
**Response (`201 Created`):**
```json
{
  "id": 5,
  "userId": 5,
  "name": "Nurul Aina",
  "email": "aina@example.com",
  "role": "user",
  "roleId": 2,
  "roleName": "Community User",
  "communityType": "Commuter",
  "phone": "012-3456789",
  "is_active": true,
  "created_at": "2026-12-22T10:15:00.000000Z",
  "updated_at": "2026-12-22T10:15:00.000000Z"
}
```

### B. Complaint with Supporting Photo (`POST /api/feedback`)
**Request (`multipart/form-data`):**
- `title`: `"Loud piling vibration near shoplot"`
- `feedbackType`: `"complaint"`
- `complaintCategory`: `"Ground Vibration & Shaking"`
- `location`: `"Jalan Penang, George Town"`
- `description`: `"Heavy ground vibrations experienced inside residential units starting 8:00 AM daily."`
- `attachment`: `(binary image file: vibration_crack.jpg)`

**Response (`201 Created`):**
```json
{
  "id": 11,
  "feedbackId": 11,
  "reference_number": "FB-0011",
  "user_id": 5,
  "userId": 5,
  "title": "Loud piling vibration near shoplot",
  "category": "Construction Noise",
  "feedbackType": "complaint",
  "complaintCategory": "Ground Vibration & Shaking",
  "businessName": null,
  "disruptionType": null,
  "location": "Jalan Penang, George Town",
  "description": "Heavy ground vibrations experienced inside residential units starting 8:00 AM daily.",
  "attachment_url": "http://localhost:8001/api/supporting-photos/1",
  "status": "pending",
  "status_histories": [
    {
      "id": 18,
      "from_status": null,
      "to_status": "pending",
      "changed_at": "2026-12-22T10:20:00.000000Z"
    }
  ],
  "created_at": "2026-12-22T10:20:00.000000Z",
  "updated_at": "2026-12-22T10:20:00.000000Z"
}
```

### C. Atomic Admin Reply + Status Change (`POST /api/feedback/11/responses`)
**Request:**
```json
{
  "message": "Our site safety engineer inspected the perimeter and scheduled vibration monitoring sensors.",
  "actionTaken": "Vibration gauges installed; contractor piling speed capped.",
  "status": "in_progress"
}
```
**Response (`201 Created`):**
```json
{
  "response": {
    "id": 5,
    "responseId": 5,
    "feedback_id": 11,
    "feedbackId": 11,
    "admin_id": 1,
    "admin_name": "Admin User",
    "message": "Our site safety engineer inspected the perimeter and scheduled vibration monitoring sensors.",
    "responseMessage": "Our site safety engineer inspected the perimeter and scheduled vibration monitoring sensors.",
    "actionTaken": "Vibration gauges installed; contractor piling speed capped.",
    "created_at": "2026-12-22T10:25:00.000000Z",
    "responseDate": "2026-12-22T10:25:00.000000Z"
  },
  "feedback": {
    "id": 11,
    "reference_number": "FB-0011",
    "status": "in_progress",
    "updated_at": "2026-12-22T10:25:00.000000Z"
  }
}
```

---

## 6. Execution Phases, Risks, Rollback & Pass Conditions

### Execution Order & Pass Conditions
1. **Phase 1 — Laravel 13 Scaffold & Environment Alignment:**
   - Restore `backend/.gitkeep`, scaffold Laravel 13 without auto SQLite migration, install Sanctum, configure CORS & `backend/.env` / `.env.example` & `frontend/.env`.
   - **Pass Condition:** `php backend/artisan --version` succeeds, `composer.lock` exists, no `backend/backend`.
2. **Phase 2 — Database & Baseline Seeding (`mutiara_lrt_db` + `mutiara_lrt_test`):**
   - Start/verify XAMPP MariaDB on `127.0.0.1:3306`, create both databases, run migrations and repeatable seeders.
   - **Pass Condition:** `php backend/artisan migrate:status` clean; seeded counts equal `4` users, `4` announcements, `3` road closures, `10` feedback (`5` pending / `3` in_progress / `2` resolved), `4` responses, `16` stations, `4` construction zones, `16` route points.
3. **Phase 3 — Module 1 (Auth, Sanctum SPA Cookies, Admin Users):**
   - Stateful Sanctum login/register/logout/profile + admin users CRUD & guards + React `AuthContext` async boot & `RegisterPage` `password_confirmation`.
   - **Pass Condition:** Session cookie auth passes login, reload (`GET /api/user`), logout invalidation, inactive rejection, role checks, and self/last-admin guards.
4. **Phase 4 — Module 2 (Announcements, Road Closures & Map):**
   - Public + admin endpoints, draft protection (`404`), construction progress fields, coordinate pairing, ordered route polyline.
   - **Pass Condition:** Public views exclude drafts; admin closure with coordinates immediately shows on Leaflet map; non-coord closures stay off map.
5. **Phase 5 — Module 3 (Feedback & Private Photo Storage):**
   - Conditional complaint/business validation, canonical category normalization, DB-backed `FB-XXXX`, `FormData` upload to private disk, authorized `GET /api/supporting-photos/{id}`.
   - **Pass Condition:** Photo uploads, survives page reload, opens in authorized owner/admin session, and returns `403` to other community users.
6. **Phase 6 — Module 4 (Admin Feedback, Atomic Reply, Dashboards & Reports):**
   - Rich filtering + submitter metadata, atomic reply+status+history transaction, real status timelines, dynamic dashboards + monthly trends, immutable `REP-XXXX` snapshots + safe CSV export.
   - **Pass Condition:** Baseline 10/5/3/2 (20%) updates accurately to 10/4/4/2 upon transition; single combined reply produces exactly 1 response + 1 history transition; saved reports remain immutable when new feedback arrives.
7. **Phase 7 — Automated & E2E Browser Verification:**
   - Full PHPUnit suite on `mutiara_lrt_test`, `npm run lint`, `npm run build`, and live dual-server browser flow.
8. **Phase 8 — Documentation & Handover:**
   - Update `README.md`, finalize `docs/PART_B_PLAN.md` checklist.

### Risks & Mitigations
- **Port 8000 occupied by unrelated `ReClo` server:** Use `http://localhost:8001` cleanly across both apps (or document stopping `ReClo` to reclaim `8000`).
- **XAMPP MariaDB currently stopped (`ERROR 2002` on `3306`):** Attempt starting XAMPP MariaDB safely or provide exact XAMPP/phpMyAdmin SQL step if manual GUI start is needed, while continuing independent code work.
- **Database safety:** Strictly avoid `migrate:fresh`, `refresh`, `db:wipe`, `DROP`, or `TRUNCATE` on `mutiara_lrt_db`; isolate resetting feature tests strictly to `mutiara_lrt_test` with verified `DB::connection()->getDatabaseName()` check.
- **Rollback Approach:** Every phase keeps atomic edits on local working tree (`git diff` reviewable); Laravel migrations support `down()`, and `database/database.sqlite` will not be touched or committed.
