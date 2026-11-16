# Northwind University — Assessment Platform

Laravel 13 quiz/certification platform (JSON-only API + jQuery/Tailwind frontend), fully containerized with Docker.

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/)
- [Docker Compose](https://docs.docker.com/compose/) (bundled with modern Docker Desktop / Docker Engine as `docker compose`)

No local PHP, Composer, or MySQL required — everything runs in containers.

## Run

```bash
docker compose up -d --build
```

The `app` container's entrypoint runs automatically on boot:

- installs PHP dependencies with Composer (only if `vendor/` is missing),
- creates the writable Laravel dirs (`storage/framework/*`, `bootstrap/cache`) private certificate storage (`storage/app/private/certificates`) and the public upload dir (`public/uploads/questions`),
- waits for the database (up to 60s), then runs `php artisan migrate --force --seed` (idempotent). If migrations fail, startup fails loudly instead of being silently ignored.

Once the stack is up, open http://localhost:8090.

## Services

| Service    | Image / Build                     | Purpose                          | Port (host:container) | URL                     |
|------------|-----------------------------------|----------------------------------|-----------------------|-------------------------|
| app        | build `docker/php/Dockerfile` (php:8.4-fpm) | Laravel application (php-fpm) | 9000 (internal only)  | —                       |
| nginx      | `nginx:1.27-alpine`               | Web server / reverse proxy       | 8090:80               | http://localhost:8090   |
| mysql      | `mysql:8.4`                       | Database                         | 3307:3306             | localhost:3307          |
| phpmyadmin | `phpmyadmin:5.2`                  | Database admin UI                | 8091:80               | http://localhost:8091   |

The `app` container listens on port 9000 internally and is reached by nginx over the `uninet` bridge network; it is not published to the host.

## Environment

MySQL credentials come from `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`) and are interpolated by `docker-compose.yml`. Set your own values there; none are hardcoded.

Connect from the host at `localhost:3307` with the `.env` credentials, or via phpMyAdmin at http://localhost:8091 (`PMA_HOST=mysql`, upload limit 256M).

Application config lives in `.env` — copy `.env.example` to `.env` if not already present.

`APP_DISPLAY_TIMEZONE` (default `Asia/Manila`) is used for the certificate issue date. The database stays in UTC, and the browser shows times in the viewer's local timezone.

`APP_DEBUG` is `false` by default; errors are written to `storage/logs/laravel.log`. MySQL enforces `utf8mb4` / `utf8mb4_unicode_ci` and UTC (`+00:00`) via `docker/mysql/my.cnf`.

## Volumes & persistence

- **`uni_mysql_data`** — named volume mounted at `/var/lib/mysql`; database data persists across `docker compose down` / `up`.
- **Bind mounts** — the project root is mounted into `app` and `nginx` at `/var/www/html`, so code changes are reflected live. Config is mounted read-only: `docker/php/php.ini`, `docker/nginx/default.conf`, `docker/mysql/my.cnf`.

To wipe the database and start fresh, remove the named volume:

```bash
docker compose down -v
```

## Common commands

```bash
# Follow logs (all services, or one)
docker compose logs -f
docker compose logs -f app

# Stop the stack (data in uni_mysql_data is preserved)
docker compose down

# Rebuild after changing the Dockerfile / dependencies
docker compose up -d --build

# Open a shell in the app container
docker compose exec app bash

# Run artisan commands
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan db:seed
```

The app container is named `uni_app`, so `docker exec -it uni_app bash` works too.

## Verify

1. Open http://localhost:8090 — the app landing page should load.
2. Log in with a seeded account:

   - The admin account `admin@example.test` is created on first seed with the password from env `SEED_ADMIN_PASSWORD`. If unset, a random password is generated and printed once in `docker logs uni_app`.
   - Seeding never resets an existing user's password, role, or admin-edited settings.
   - A demo candidate `candidate@example.test` is seeded only when `APP_ENV=local`, with the same rule (env `SEED_CANDIDATE_PASSWORD`).

70 sample questions (35 basic + 35 advanced) and default settings are seeded on first boot. You can also browse the database at http://localhost:8091.

## Architecture

- **API**: `routes/api.php` mounted under the `web` middleware group with an `/api` prefix
  (session auth + CSRF for same-origin jQuery). Every response uses
  `{ success, message, data, errors }`; lists add a `pagination` block. All list/pagination
  endpoints are **POST** with a custom JSON pagination envelope — no `?page=`, no Blade-rendered tables.
- **Auth**: session-based, roles `admin` / `candidate`. Public candidate self-registration;
  admins manage users (create/edit/toggle/reset-password) from the admin console.
- **Domain**: `app/Services/{QuizService,CertificateService,AuditService}`,
  `app/Http/Controllers/University/*`. Quiz flow covers Basic → Advanced tracks, scoring,
  configurable lockout (`lockout_minutes`, default 60), and PDF certificates with public verification.
- **Certificates**: rendered with dompdf, verifiable publicly by code (see below).
- **Frontend**: Blade page shells only; all data is fetched and rendered by `public/js/app.js`
  + per-page scripts via POST AJAX.

## Certificates

- PDFs are stored privately in `storage/app/private/certificates` (not web-accessible) and served only via `/certificate/view/{code}` and `/certificate/download/{code}` to the owner or an admin.
- Each certificate stores a SHA-256 fingerprint, shown on `/verify`, where anyone can check a PDF file against it. This is an integrity check, not a cryptographic signature.
- `docker exec -u www-data uni_app php artisan certificates:regenerate [--purge-legacy]` re-renders all PDFs (run as `www-data` so php-fpm can still rewrite the files).

## Key endpoints (all POST)

```
/api/login  /api/register  /api/logout  /api/me  /api/verify
/api/quiz/{session,start,answer,submit,history,certificates,certificate}
/api/admin/questions/{list,show,create,update,delete,bulk,upload-image,categories}
/api/admin/candidates/{list,reset,export}
/api/admin/users/{list,create,update,toggle-active,reset-password}
/api/admin/{settings/get,settings/update,stats,audit/list}
```

## License

MIT — see [LICENSE](LICENSE).
