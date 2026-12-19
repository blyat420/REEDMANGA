# REED Laravel architecture

## Overview

REED is a server-rendered Laravel 13 application. A small amount of plain JavaScript improves the experience but is not required to read anything.

```
Browser ──► routes/web.php   ──► Controllers ──► Blade views (resources/views) + public/css, public/js
        ──► routes/admin.php ──► Admin\* controllers (behind the "staff" middleware) ──► admin Blade views
        ──► routes/api.php   ──► Api\* controllers ──► JSON Resources (read-only)
                                     │
                     Models (Eloquent) + Support classes ──► SQLite / MySQL, storage/app/public
```

Choices and their reasons:

- **Blade, no SPA framework.** The old prototype was static HTML. Server-rendered pages keep it fast, indexable and usable without JavaScript, and the brief asked for Blade without React, Vue or Inertia.
- **No build step.** CSS and JS are plain files in `public/`, versioned by modification time (`?v=filemtime`). There is no `package.json`, so deploying needs only PHP and Composer.
- **No extra Composer packages.** The admin dashboard, roles, uploads and API use only the framework itself: Gates and Policies instead of a permissions package, and Blade instead of an admin-panel package.
- **Bookmarks and reading history stay in the browser** (`localStorage`). They hold only manga slugs and chapter numbers, which keeps them working for guests. Signed-in features that need the server (community posts, likes, saves, profile) use the database.

## Directory map

| Path | Contents |
|---|---|
| `app/Http/Controllers/` | Public site: `HomeController`, `CatalogController` (browse, popular, genres), `MangaController` (detail), `ReaderController`, `CommunityController`, `ProfileController`, `LegacyRedirectController` |
| `app/Http/Controllers/Auth/` | `LoginController`, `RegisterController`, `AdminLoginController` |
| `app/Http/Controllers/Admin/` | `DashboardController`, `MangaController`, `ChapterController`, `ChapterPageController`, `GenreController`, `HomepageController`, `CommunityController`, `UserController`, `SettingsController`, `ActivityLogController`, `AccountController` |
| `app/Http/Controllers/Api/` | `MangaController`, `ChapterController`, `GenreController`, `HomeController` |
| `app/Http/Requests/Admin/` | `MangaRequest`, `ChapterRequest`, `GenreRequest`: validation, normalising input and slug generation |
| `app/Http/Resources/` | `MangaResource`, `ChapterResource`, `GenreResource`: the API's output shape (only public fields) |
| `app/Http/Middleware/` | `EnsureStaff` (alias `staff`), `EnsureSuperAdmin` (alias `super`), `EnsureAccountActive` (appended to the web group) |
| `app/Models/` | `User`, `Manga`, `Chapter`, `ChapterPage`, `Genre`, `CommunityPost`, `CommunityComment`, `HomeItem`, `SiteSetting`, `ActivityLog` |
| `app/Policies/` | `MangaPolicy`, `UserPolicy`, `CommunityPostPolicy` |
| `app/Support/` | `CatalogQuery` (one search/filter/sort implementation shared by the website and the API), `ImageStore` (validated image storage), `UploadLimits` (reads PHP's upload limits), `Like` (wildcard-safe text search) |
| `app/Console/Commands/CreateAdmin.php` | `php artisan reed:create-admin` |
| `config/reed.php` | Upload limits, catalog page sizes, the allowed site-setting keys and their defaults |
| `database/seeders/data/catalog.php` | The sourced catalog data |
| `resources/views/` | `layouts/app`, `partials/*`, `components/icon`, public pages, `admin/*`, `errors/*` |
| `public/css/reed.css`, `public/js/reed.js` | Public site styles and behaviour |
| `public/css/admin.css`, `public/js/admin.js` | Admin styles and behaviour |
| `legacy/static-prototype/` | The original static site, kept for reference and not served |
| `tests/Feature`, `tests/Unit`, `tests/Fixtures/images` | PHPUnit tests and generated test images |

## Request flow and middleware

| Group | Middleware | Notes |
|---|---|---|
| Public pages | `web` (sessions, CSRF, cookies) + `EnsureAccountActive` | Guests can browse, read and view the community. |
| Signed-in reader actions | `auth`; posting, commenting, liking and saving also use `throttle:community` (20/min per user) | Profile, community writes |
| Sign in, register, admin sign in | `guest` + `throttle:login` (5/min per email and IP, 20/min per IP) | |
| `/admin/*` | `web` + `staff` (active Super Admin or Admin) | Guests are redirected to `/admin/login`; signed-in readers get 403. |
| Super-admin-only routes | `+ super` | Site settings, role changes |
| `/api/v1/*` | `api` + `throttle:api` (120/min per IP) | Stateless, GET only, always JSON (errors too) |

`EnsureAccountActive` signs out a user whose account was deactivated, on their next request, so a deactivation takes effect immediately rather than when the session expires.

## Authentication and authorisation

- **Sessions** are Laravel's database-backed sessions. On sign-in the session ID is regenerated, and on sign-out it is invalidated and the CSRF token regenerated.
- **Passwords** use the `hashed` cast (bcrypt) and the rule `Password::min(8)->letters()->numbers()`. Sign-in errors are generic ("That email and password don't match an account."), so they don't reveal which emails exist.
- **Readers and staff use separate sign-in pages** (`/login`, `/admin/login`). The admin sign-in accepts only staff accounts.
- **Roles:** `super_admin`, `admin` (Admin / Editor), `user` (Reader). `role` and `is_active` are not mass-assignable. They change only through the role and status actions, which policies guard.
- **Gates** (`AppServiceProvider`): `access-admin`, `manage-settings` (Super Admin), `manage-staff` (Super Admin), `moderate-community` (staff).
- **Policies:**
  - `MangaPolicy`: staff can create and edit; only a Super Admin can trash, restore or permanently delete.
  - `UserPolicy`: an Admin can activate or deactivate Readers only; a Super Admin can manage everyone except themselves, and the last active Super Admin can't be deactivated or demoted.
  - `CommunityPostPolicy`: authors delete their own posts, staff moderate.
- **Every check is on the server.** Buttons are hidden when the user can't use them, but the route, middleware or policy refuses the request anyway. The tests cover this directly.

## Uploads (`App\Support\ImageStore`)

Every image (covers, banners, chapter pages, avatars, logo, favicon) goes through the same path:

1. **Validation:** `file`, `mimes:jpg,jpeg,png,webp` and `mimetypes:image/jpeg,image/png,image/webp` (the content is sniffed with `fileinfo`), plus a size limit per type from `config/reed.php`, capped at PHP's `upload_max_filesize`.
2. `getimagesize()` must read the file as a real image, at most 12,000 px on either side (this guards against decompression bombs). This runs **before** anything is written to disk.
3. **Storage:** a generated UUID filename, with the extension taken from the detected type and never from the uploaded name, in a fixed folder per owner: `manga/{id}/cover`, `manga/{id}/chapters/{chapterId}`, `avatars/{userId}`, `site/`. User input never becomes part of a path, so path traversal is not possible.
4. **Deletion:** files are deleted only when their path is inside one of REED's own folders (`ImageStore::isManaged`).

**Chapter uploads** accept many files in one request. Pages are sorted by filename in natural order, so `page-2` comes before `page-10`, and added after the existing pages. The admin JavaScript splits a large selection into batches that fit PHP's `max_file_uploads` and `post_max_size` (`UploadLimits`), shows progress for each batch, and reports per-file errors. If any file in a request is invalid, none of that request's files are stored.

The `public` disk's URL is the root-relative `/storage` (env `PUBLIC_STORAGE_URL`), so image links work on any domain or port. The API turns them into absolute URLs.

## Public pages

| Route | Controller | Notes |
|---|---|---|
| `/` | `HomeController` | Hero carousel and editor's picks from `home_items`, recently added, a genre spotlight, a genre cloud and an optional promo band, each switchable in the admin |
| `/manga` | `CatalogController@index` | Search by title and alternative titles, filter by genre and status, sort, paginate (12 per page) |
| `/popular` | `CatalogController@popular` | Editor's picks plus "Most discussed" (count of published community posts). REED tracks no views, and the page says so. |
| `/genres`, `/genres/{slug}` | `CatalogController` | An unknown genre returns 404 with suggestions |
| `/manga/{slug}` | `MangaController@show` | Details, "Not available" for missing facts, source link, chapter list, related titles |
| `/manga/{slug}/chapter/{number}` | `ReaderController@show` | Vertical reader, previous/next and chapter select, keyboard ← →, progress bar, page counter, retry for failed images |
| `/bookmarks` | view | Rendered in the browser from `localStorage` using `/api/v1/manga?slugs=` |
| `/community` | `CommunityController` | Read for everyone; post, comment, like and save when signed in |
| `/login`, `/register`, `/profile` | Auth and profile controllers | |
| `/premium`, `/help`, `/terms`, `/privacy` | views | Premium lists planned plans only: no prices and no checkout |
| `/{page}.html` | `LegacyRedirectController` | 301 from the old prototype URLs |

## Front-end behaviour (`public/js/reed.js`)

- A `localStorage` wrapper that fails safely when storage is blocked, for bookmarks (`reed.bookmarks.v1`) and history (`reed.history.v1`, at most 50 entries).
- DOM nodes are built with `textContent`, never `innerHTML` with data.
- A carousel with manual controls only (buttons, dots, arrow keys, swipe). Inactive slides are `inert`, and there is no autoplay.
- Reader keyboard navigation, image retry, a progress bar and a page counter.
- Form helpers: a show/hide password toggle, character counters, client-side checks that mirror the server rules, Discard enabled only when a form has changes, confirmation for destructive actions, and a toast region (`aria-live`).
- Community likes and saves use `fetch` with the CSRF token. Without JavaScript the same forms submit normally.

## Error handling

Custom error pages: `403`, `404`, `419` (session expired), `429`, `500`, `503`. The 500 page is standalone HTML, so it renders even if the layout fails. Requests that expect JSON, and every `/api/*` request, get JSON errors. With `APP_DEBUG=false` no stack traces or environment values are shown.

## Security checklist

| Concern | How it is handled |
|---|---|
| XSS | Blade `{{ }}` escaping everywhere. `{!! !!}` is used only for hard-coded SVG icon markup, never for data. JS uses `textContent`. |
| CSRF | `@csrf` on every form; the JS sends `X-CSRF-TOKEN` |
| SQL injection | Eloquent and query bindings; raw `LIKE` fragments use bound parameters with fixed column names |
| Open redirects | "Back" redirects accept only same-host referers (`Controller::backUrl`) |
| Mass assignment | Explicit `$fillable`; role and status are excluded |
| Brute force | Rate limits on sign-in and registration; generic error messages |
| Secrets | Only in `.env`, which is git-ignored. `.env.example` has empty admin values. The admin command never takes a password as an argument. The activity log strips credential-like keys. |
| Uploads | See above |
| Unsafe links | Admin-entered URLs must be `http(s)://` or root-relative `/...`; `javascript:` and protocol-relative `//` links are rejected |

## Known limitations

- Bookmarks and reading history are kept per browser and do not sync between devices, even for signed-in users. A database-backed sync would be the next step.
- There is no email sending, so no "forgot password" email and no email verification. A signed-in user can change their own password. For a staff account, `php artisan reed:create-admin --email=... --role=admin --promote` (or `--role=super_admin`) sets a new password. Pass the account's current role, because `--promote` also applies `--role`. A Reader who forgets their password currently has no self-service reset, and this is the most important feature to add once a mail service is configured.
- Images are stored as uploaded. Without GD/Imagick there is no automatic resizing or thumbnail generation, so upload images already sized for the web (for example, chapter pages about 800–1200 px wide).
- Tested on SQLite and MariaDB 10.11. On hosts that default to MyISAM, set `DB_ENGINE=InnoDB`. On hosts without symbolic links, set `PUBLIC_STORAGE_ROOT=public/storage` (see deploy/infinityfree/).
- Premium is a plans page only. There is no payment integration by design.
