# Mutiara Line Update: Backend API

Laravel 12 REST API with MySQL and Sanctum tokens. It contains login, registration
and user account management, the Community Feedback and Business Disruption Reporting
module (CB01 to CB07), announcements, road closures, map data and feedback reports.

## Setup

You need PHP 8.2 to 8.5, Composer and MySQL. Create an empty MySQL database
called `mutiara_line`, then run these commands in `backend/`:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Edit `DB_USERNAME` and `DB_PASSWORD` in `.env` before migrating if yours differ.

Photos can be up to 5 MB. Set `upload_max_filesize` to at least `5M` and
`post_max_size` to at least `8M` in `php.ini`. The PHP default for uploads is 2 MB.

### Updating a database that you already use

These commands add the newer tables and their sample data. Your existing accounts
and feedback stay the same.

```bash
php artisan migrate
php artisan db:seed --class=ProjectInformationSeeder
```

## Tests

The tests use SQLite in memory, so they never touch your MySQL data.

```bash
php artisan test
```

## Feedback endpoints

Every endpoint in this table needs an `Authorization: Bearer <token>` header.

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/feedback` | User. Business reports need a Business Owner account |
| GET | `/api/feedback` | User, own records only |
| GET | `/api/feedback/{id}` | Owner or admin |
| GET | `/api/feedback/{id}/responses` | Owner or admin |
| GET | `/api/admin/feedback` | Admin |
| PATCH | `/api/admin/feedback/{id}/status` | Admin |
| POST | `/api/admin/feedback/{id}/responses` | Admin |
| PUT | `/api/admin/feedback-responses/{id}` | Admin |

Submit feedback as `multipart/form-data` when it has a photo. The fields are
`feedbackType` (`complaint` or `business`), `title`, `location`, `description` and
`photo` (optional). Complaints also need `complaintCategory`. Business reports also
need `businessName` and `disruptionType`.

## Project information endpoints

Visitors can read these without an account. Changes need an admin token.

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/announcements` | Public. Published only, admins also get drafts and archived |
| GET | `/api/announcements/{id}` | Public. Published only, admins can open any |
| POST | `/api/announcements` | Admin |
| PUT | `/api/announcements/{id}` | Admin |
| DELETE | `/api/announcements/{id}` | Admin |
| GET | `/api/road-closures` | Public. Active first, then scheduled, then completed |
| GET | `/api/road-closures/{id}` | Public |
| POST | `/api/road-closures` | Admin |
| PUT | `/api/road-closures/{id}` | Admin |
| DELETE | `/api/road-closures/{id}` | Admin |
| GET | `/api/stations` | Public |
| GET | `/api/construction-zones` | Public |
| GET | `/api/map/route` | Public. The line as `[latitude, longitude]` pairs |

## Feedback report endpoints

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/admin/reports` | Admin. Fields: `title` and `notes`. The API does the counting |
| GET | `/api/admin/reports` | Admin |
| GET | `/api/admin/reports/{id}` | Admin |

## Accounts

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/register` | Public. Always creates role `user` |
| POST | `/api/login` | Public. Returns `token` and `data` (the user) |
| POST | `/api/logout` | Signed in. Deletes the current token |
| GET | `/api/user` | Signed in |
| PUT | `/api/user` | Signed in. Changes own name and phone only |
| GET | `/api/admin/users` | Admin |
| PATCH | `/api/admin/users/{id}/status` | Admin. Field: `is_active` |
| PATCH | `/api/admin/users/{id}/role` | Admin. Field: `role` (`admin` or `user`) |
| DELETE | `/api/admin/users/{id}` | Admin. Feedback from the account is kept |

Admins cannot suspend, delete or change the role of their own account.

`auth:sanctum` also rejects suspended users (`is_active = false`), so new protected
routes only need that middleware.

The seeder creates three demo accounts. The password for all of them is `Demo12345!`.

| Email | Account |
|---|---|
| `admin@demo.test` | Admin |
| `siti@demo.test` | Resident |
| `user@demo.test` | Business Owner |
