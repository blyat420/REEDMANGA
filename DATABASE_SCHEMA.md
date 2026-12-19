# REED database schema

Defined by the migrations in `database/migrations/`. The same migrations run on SQLite (local) and MySQL/MariaDB (production). They use only portable column types, and the test suite passes on both SQLite and MariaDB 10.11.

```
users ─┬─< community_posts >─┬─< community_comments
       │                     ├─< community_post_likes  >── users
       │                     └─< community_saved_posts >── users
       ├─< activity_logs
       └─< manga (created_by / updated_by)

genres >──< genre_manga >──< manga ─┬─< chapters ─< chapter_pages
                                    ├─< home_items
                                    └─< community_posts (optional link)

site_settings   (key/value)
sessions, cache, cache_locks, jobs, job_batches, failed_jobs, password_reset_tokens   (Laravel defaults)
```

`>──<` is many-to-many, `─<` is one-to-many.

## users

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| name | string | 2–40 characters, validated |
| email | string, unique | stored lowercase |
| email_verified_at | timestamp, null | |
| password | string | bcrypt hash (`hashed` cast). Plain passwords are never stored or logged, and the hash is hidden from serialisation. |
| role | string(20), indexed | `super_admin`, `admin` (shown as "Admin / Editor") or `user` (Reader). Default `user`. Not mass-assignable. |
| avatar | string, null | path on the `public` disk, e.g. `avatars/3/<uuid>.jpg` |
| bio | text, null | up to 500 characters |
| is_active | boolean, indexed | `false` signs the user out on their next request and blocks sign-in. Not mass-assignable. |
| last_login_at | timestamp, null | set at each successful sign-in |
| remember_token, created_at, updated_at | | |

## genres

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| name | string(60) | unique (checked in validation) |
| slug | string(80), unique | used in `/genres/{slug}` |
| description | text, null | up to 1000 characters |

## manga

The table is named `manga` (the plural of manga is manga).

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| title | string(200) | |
| slug | string(220), unique | generated from the title if left empty. Unique across trashed rows too, so restoring never clashes. |
| alternative_titles | json, null | array of strings: original-language titles, romanisations, abbreviations. Searched by the catalog search. |
| synopsis | text, null | |
| author, artist | string(160), null | left empty when unknown, never guessed |
| format | string(60), null | e.g. "Korean webtoon, based on a web novel" |
| cover_image, banner_image | string, null | paths on the `public` disk: `manga/{id}/cover/<uuid>.jpg` |
| release_year | smallint, null | year of first publication (1900 to next year) |
| status | string(20), indexed | visibility on REED: `draft` or `published` |
| publication_status | string(20), indexed | the series itself: `ongoing`, `completed`, `hiatus`, `cancelled`, `unknown` |
| metadata_source | string(500), null | URL of the official or source page |
| metadata_verification_status | string(20) | `verified`, `partial`, `unverified` |
| metadata_notes | text, null | provenance notes, admin only (never in the API or public pages) |
| created_by, updated_by | FK → users, null on delete | |
| published_at | timestamp, null, indexed | set the first time the manga is published. A future date keeps it hidden until then. |
| created_at, updated_at, deleted_at | | soft deletes: "Move to trash" sets `deleted_at` |

A manga is **public** when `status = 'published'`, `published_at <= now()` and `deleted_at IS NULL` (`Manga::published()` scope).

## genre_manga

| Column | Type | Notes |
|---|---|---|
| genre_id | FK → genres, cascade on delete | |
| manga_id | FK → manga, cascade on delete | composite PK (genre_id, manga_id), extra index on manga_id |

## chapters

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| manga_id | FK → manga, cascade on delete | |
| number | decimal(8,2) | supports 12.5 and similar; unique per manga |
| title | string(200), null | |
| slug | string(40) | `chapter-12-5`; unique per manga |
| synopsis | text, null | |
| release_date | date, null | official release date, only if known |
| status | string(20), indexed | `draft` or `published`. New chapters always start as `draft`; publishing requires at least one page. |
| page_count | smallint | kept in sync when pages are added or removed |
| published_at | timestamp, null | when it went live on REED |

## chapter_pages

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| chapter_id | FK → chapters, cascade on delete | |
| image_path | string | `manga/{manga_id}/chapters/{chapter_id}/<uuid>.<ext>`. The extension comes from the detected image type, not the uploaded name. |
| page_number | smallint | reading order, renumbered 1..n after every reorder or delete; index (chapter_id, page_number) |
| original_filename | string(255), null | shown to admins only |
| width, height | smallint, null | read from the file at upload |
| size_bytes | int, null | |

Deleting a chapter or page also deletes its files. Permanently deleting a manga deletes its whole `manga/{id}` folder.

## community_posts

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| user_id | FK → users, cascade on delete | |
| manga_id | FK → manga, null on delete | optional "about this series" link; only public manga can be linked |
| content | text | 2–1000 characters, stored as typed and escaped when displayed |
| status | string(20), indexed | `published`, `pending` (when approval is required) or `hidden` (by a moderator) |
| index | (status, created_at) | |

## community_comments

`id`, `post_id` (FK → community_posts, cascade), `user_id` (FK → users, cascade), `content` (text, 1–500 characters), `status` (`published` or `hidden`), timestamps.

## community_post_likes, community_saved_posts

`id`, `post_id` (FK, cascade), `user_id` (FK, cascade), timestamps, with a **unique (post_id, user_id)** constraint, so a like or save can't be counted twice.

## home_items

The editorial homepage selections.

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| section | string(20) | `hero` (top carousel) or `picks` (editor's picks) |
| manga_id | FK → manga, cascade on delete | unique per section |
| position | unsigned int | display order |
| is_active | boolean | inactive items stay listed in the admin but are not shown |
| blurb | string(240), null | optional one-line pitch |

Only items whose manga is public are shown, so a draft or trashed manga drops off the homepage automatically.

## site_settings

`id`, `key` (string(80), unique), `value` (text, null), timestamps.

Only the keys listed in `config/reed.php` → `settings.defaults` can be stored, and any other key is ignored: `site_name`, `site_tagline`, `site_description`, `contact_email`, `contact_instagram`, `footer_note`, `logo`, `favicon`, `community_require_approval`, `promo_active`, `promo_title`, `promo_text`, `promo_cta_label`, `promo_cta_url`, `home_show_picks`, `home_show_recent`, `home_show_genres`, `home_genre_spotlight`. The values are cached and the cache is cleared on save. Credentials never go in this table; they belong in `.env`.

## activity_logs

| Column | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| user_id | FK → users, null on delete | who did it |
| action | string(60), indexed | e.g. `manga.created`, `chapter.published`, `user.role_changed` |
| subject_type, subject_id | string(60) / bigint, null | what it was done to; index (subject_type, subject_id) |
| description | string(255) | human-readable line shown in the admin |
| properties | json, null | small details such as old and new status. Keys that look like credentials (password, token, secret, key) are removed before saving, at any depth. |
| created_at | timestamp, indexed | |

## Seed data

`php artisan db:seed` runs three seeders. Each only adds what is missing:

- **SettingsSeeder:** default site settings and contact details.
- **CatalogSeeder:** 14 genres and 20 manga (10 manga, 10 manhwa) from `database/seeders/data/catalog.php`, with sources in CONTENT_SOURCES.md. Copies the 4 banners and 20 covers in `database/seeders/assets/manga/` onto the `public` disk and adds the homepage selections. It creates **no chapters**, because the project has no licensed chapter artwork.
- **AdminSeeder:** creates a Super Admin only if `REED_ADMIN_EMAIL` and `REED_ADMIN_PASSWORD` are set in the environment. Otherwise it does nothing.

## Changing the schema safely

- Add a new migration; never edit a migration that has already run on a real database.
- Back up the database first (`mysqldump`, or copy the `.sqlite` file).
- Run `php artisan migrate`. Never use `migrate:fresh`, `migrate:reset` or `db:wipe` on a database with real data.
