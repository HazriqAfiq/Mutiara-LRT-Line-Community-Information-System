# Mutiara Line Update: Backend API

Laravel 11 REST API with MySQL and Sanctum tokens. It currently contains the
Community Feedback and Business Disruption Reporting module (CB01 to CB07).

## Setup

You need PHP 8.2 or newer, Composer and MySQL. Create an empty MySQL database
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

## Tests

The tests use SQLite in memory, so they never touch your MySQL data.

```bash
php artisan test
```

## Feedback endpoints

Every endpoint needs an `Authorization: Bearer <token>` header.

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

## Needed from the login module

The login, register and logout endpoints are not included. The `users` table has
two columns that this module depends on:

- `role`: `admin` or `user`
- `community_type`: must be exactly `Business Owner` for business reports
