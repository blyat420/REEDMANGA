# REED.

REED is a manga and webtoon discovery site with a built-in reader, reader accounts, a community board and an admin dashboard. It started as a static HTML prototype and has been rebuilt as a Laravel application.

- **Public site:** home, browse with search and filters, popular, genres, series detail, chapter reader, bookmarks and reading history, community, sign in and registration, profile, premium (plans only, no payments), help, terms and privacy.
- **Admin dashboard** at `/admin`: manage manga, chapters and page images, genres, homepage selections, community moderation, users and roles, site settings, and the activity log.
- **Read-only JSON API** at `/api/v1`.

The original prototype is kept unchanged in `legacy/static-prototype/`. Old URLs such as `/index.html` and `/manga-detail.html?id=sl` redirect to their new pages.

## Stack

| | |
|---|---|
| Framework | Laravel 13.48 (PHP 8.3 or newer) |
| Views | Blade templates, plain CSS (`public/css/reed.css`, `public/css/admin.css`) and plain JavaScript (`public/js/reed.js`, `public/js/admin.js`). No Node.js, Vite or front-end framework is needed. |
| Database | SQLite for local development, MySQL 8 (or MariaDB 10.6+) for production. The full test suite also passes on MariaDB 10.11 (19 December 2026). |
| Auth | Laravel session authentication, bcrypt password hashing, roles: Super Admin, Admin / Editor, Reader |
| Storage | `public` disk (`storage/app/public`, served from `/storage`) |
| Tests | PHPUnit 12: 70 tests, 540 assertions, passing on PHP 8.3 and 8.6 |

Required PHP extensions: `pdo_sqlite` (or `pdo_mysql`), `mbstring`, `fileinfo`, `openssl`. GD/Imagick are **not** required. Uploads are checked with `fileinfo` and `getimagesize()`, which work without them.

## Run it locally

```bash
cd REEDMANGA-main
composer setup          # install, .env, app key, SQLite file, migrate, seed, storage link
php artisan reed:create-admin   # asks for email, name and a hidden password
php artisan serve       # http://localhost:8000  (admin: http://localhost:8000/admin)
```

`composer setup` runs these steps, which you can also run one by one:

```bash
composer install
cp .env.example .env            # on Windows: copy .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate
php artisan db:seed             # catalog, genres, homepage selections, default settings
php artisan storage:link        # makes uploaded images reachable at /storage
```

The seeders only add what is missing, so running `db:seed` again does not duplicate or overwrite anything.

### Creating an administrator

No administrator account is created by default, and no password is stored in the code.

```bash
php artisan reed:create-admin
php artisan reed:create-admin --email=you@example.com --name="Your Name" --role=super_admin
php artisan reed:create-admin --email=existing@example.com --role=admin --promote
```

The command asks for the password twice without showing it. For unattended setups it reads `REED_ADMIN_PASSWORD` from the environment with `--no-interaction`. The password is never accepted as a command-line option, so it does not end up in shell history.

## Tests

```bash
php artisan test
```

Tests run on an in-memory SQLite database (see `phpunit.xml`), so they never touch `database/database.sqlite`. Upload tests use the small generated images in `tests/Fixtures/images`, so the suite runs without GD. Results are in [LARAVEL_TEST_REPORT.md](LARAVEL_TEST_REPORT.md).

## Deploying to production

1. Upload the project, or `git pull`. Point the web server's document root at `public/`, never at the project root.
2. `composer install --no-dev --optimize-autoloader`
3. Create `.env` on the server (not in the repository): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, and the `DB_*` values for MySQL.
4. `php artisan key:generate` (first deploy only), then `php artisan migrate --force`, `php artisan db:seed --force` (first deploy only), and `php artisan storage:link`.
5. `php artisan reed:create-admin`
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
7. Make `storage/` and `bootstrap/cache/` writable by the web server.
8. Check PHP's `upload_max_filesize`, `post_max_size` and `max_file_uploads`. The chapter uploader adapts to them (see [ADMIN_GUIDE.md](ADMIN_GUIDE.md)), but 8M / 64M / 60 suit chapter uploads well.

**Hosts without SSH or symbolic links (InfinityFree):** use the build script, uploader and one-time web installer in [deploy/infinityfree/](deploy/infinityfree/README.md).

Back up the database before running migrations on an existing site. Never run `migrate:fresh` or `db:wipe` on a database that holds real data.

## Documentation

| File | What it covers |
|---|---|
| [PROJECT_AUDIT.md](PROJECT_AUDIT.md) | What was wrong with the original prototype and what was done about it |
| [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) | Colours, type, spacing, components, accessibility rules |
| [CONTENT_SOURCES.md](CONTENT_SOURCES.md) | Where every piece of catalog metadata comes from |
| [CONTENT_GAPS.md](CONTENT_GAPS.md) | Content the owner still needs to supply or confirm |
| [QA_REPORT.md](QA_REPORT.md) | Browser, link, flow and visual checks, and the bugs they found |
| [LARAVEL_ARCHITECTURE.md](LARAVEL_ARCHITECTURE.md) | How the application is organised |
| [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) | Tables, columns and relationships |
| [ADMIN_GUIDE.md](ADMIN_GUIDE.md) | How to use the admin dashboard |
| [API_DOCUMENTATION.md](API_DOCUMENTATION.md) | The `/api/v1` endpoints |
| [LARAVEL_TEST_REPORT.md](LARAVEL_TEST_REPORT.md) | Automated test results |

## Content and rights

REED does not include any manga chapter artwork. Chapters appear on the site only after an administrator uploads page images that the project owner has the right to publish. Series titles, names and artwork belong to their creators and publishers. See [CONTENT_GAPS.md](CONTENT_GAPS.md).

Designed and built by Rizal Jamalullail.
