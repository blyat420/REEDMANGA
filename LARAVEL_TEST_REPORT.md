# REED Laravel test report

**Date:** 19 December 2026
**Result:** 70 tests, 558 assertions, **all passing** on both PHP versions below (re-run on 20 December 2026 after the catalog grew to 20 titles; the MariaDB run was on 19 December with 540 assertions).

| Runtime | Command | Result | Time |
|---|---|---|---|
| PHP 8.6.0 (CLI) | `php artisan test` | 70 passed, 0 failed | about 8 s |
| PHP 8.3.37 (XAMPP, Windows) | `C:\xampp\php\php.exe artisan test` | 70 passed, 0 failed | about 9 s |

Laravel 13.48.0, PHPUnit 12.5.50. Neither PHP install has the GD extension. The suite is built to run without it: upload tests use real image files from `tests/Fixtures/images/`, which are generated test patterns labelled "Generated test fixture, not manga artwork".

## How the tests run

- `phpunit.xml` sets `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`, with `RefreshDatabase` in every feature test. The tests never touch `database/database.sqlite`.
- The base `TestCase` fakes the `public` disk for every test, so neither uploads nor the seeders' banner copies are written to `storage/app/public`.
- `BCRYPT_ROUNDS=4`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `MAIL_MAILER=array`.
- Factories for `User` (states `admin`, `superAdmin`, `inactive`), `Manga` (`draft`, `scheduled`), `Chapter` (`draft`), `Genre`, `CommunityPost`. Factory titles are obvious placeholders ("Test Series AB12") and are never seeded into the real catalog.

```bash
php artisan test                         # everything
php artisan test --filter=ChapterManagement
php vendor/bin/phpunit --testdox         # readable list of every test
```

## What is covered

### Public site (`tests/Feature/PublicSiteTest.php`, 12 tests)
- Every public page returns 200 with the real seeded catalog. All 20 seeded titles are public, including Attack on Titan, which can be found by its Japanese title, and The Swordmaster's Son, found by its Korean title. The new Sports genre lists Blue Lock and Blue Box. All twenty seeded covers exist on the (fake) public disk and appear on their pages, and a PNG cover keeps its `.png` name.
- Seeded pages contain no Lorem Ipsum, "Author1", fake "2 hours ago" timestamps, the old demo password or a fake checkout message.
- Draft, scheduled (future `published_at`) and trashed manga answer 404 and are missing from listings.
- Search matches alternative titles, and the genre and status filters work. Invalid filter values fall back to defaults instead of erroring.
- Search finds Korean (`전지적`) and Japanese (`ワンパン`) alternative titles, and treats `%` and `_` literally.
- An unknown genre returns 404 with suggestions.
- The reader shows only published chapters, previous/next skip drafts, and missing or non-numeric chapters return 404. A chapter without pages shows an honest notice, never substitute artwork.
- Decimal chapter numbers (`/chapter/12.5`) work.
- The homepage only features public manga.
- The popular page says that no views are counted.
- Legacy `.html` URLs redirect, including `?id=skn` to Attack on Titan.
- The sign-in page has a CSRF token and no prefilled credentials.

### Authentication (`AuthTest.php`, 10 tests)
- Registration hashes the password (never stored in plain text) and lowercases the email. A `role` or `is_active` sent in the form is ignored.
- Validation errors for name, email (including duplicates), password and terms.
- Sign-in uses the same generic error for a wrong password and an unknown email. Sign-out ends the session. `last_login_at` is recorded.
- Deactivated accounts can't sign in, and an active session is ended as soon as the account is deactivated.
- Sign-in is rate limited: the 6th attempt in a minute gets 429.
- The admin sign-in rejects reader accounts and accepts staff.
- Profile: changing name and bio, avatar upload (generated filename, stored in the user's folder), rejection of a fake image, avatar removal deleting the file, and a password change that requires the correct current password.
- The profile page never prefills a password field.
- Guests are sent to `/login` or `/admin/login` as appropriate.

### Roles and access control (`Admin/AccessControlTest.php`, 7 tests)
- A signed-in Reader gets 403 on every admin page and admin action.
- An Admin / Editor can open every staff page but gets 403 on site settings and role changes.
- Only a Super Admin can trash, restore or permanently delete manga.
- User status rules: nobody can deactivate or demote themselves, the last Super Admin is protected, Admins can only manage Readers, and invalid roles are rejected.
- Deactivated staff lose admin access immediately.
- A button hidden from Admins (Site settings) is also blocked on the server.

### Manga management (`Admin/MangaManagementTest.php`, 8 tests)
- Create with a generated slug, de-duplicated alternative titles, genres, cover and banner. A malicious upload name (`../../evil name.php.jpg`) is stored as `manga/{id}/cover/<uuid>.jpg`. Empty author stays empty.
- Slugs stay unique, trashed manga included (the second "Sample Series" gets `sample-series-2`). Invalid and duplicate custom slugs are rejected.
- Validation rejects an empty title, unknown status values, a year out of range, a `javascript:` source URL and a non-existent genre.
- Uploads reject a text file renamed `.png`, a `.txt` file and a 12,500 px wide image, and nothing is written to disk.
- Replacing an image deletes the old file; "Remove" clears it.
- Publishing sets `published_at` and logs it.
- Trash hides the manga but keeps its files; restore brings it back; permanent delete requires the exact title and removes the record, its chapters and its files.
- Admin list filters, with invalid filter values rejected.

### Chapters and pages (`Admin/ChapterManagementTest.php`, 8 tests)
- New chapters are always drafts (even if `status=published` is sent) and are hidden from the site and the API.
- Duplicate numbers, more than 2 decimals and negative numbers are rejected per manga; the same number is allowed on another manga.
- Publishing, by button or by form, is refused while the chapter has no pages.
- Uploading `page-10.webp`, `page-2.jpg`, `page-1.png` in that order stores them as pages 1, 2, 3 in natural order (a plain string sort would put page-10 first), with width, height and the original name recorded. Later uploads are appended.
- Invalid files (a text file, a fake PNG, an oversized image, an empty upload) return 422 and store nothing, not even the valid files in the same request.
- Reordering saves the new order. A partial order, or one that includes another chapter's page, is rejected. Deleting a page removes its file and renumbers the rest.
- A published chapter is readable with its pages, `/storage/...` image URLs and API output; unpublishing hides it again.
- Deleting a chapter removes its rows and its folder.

### Genres, homepage, settings, log (`Admin/CatalogSettingsTest.php`, 7 tests)
- Genre names are trimmed and de-duplicated. Deleting a genre that is in use requires confirmation and detaches it from manga without deleting them.
- Homepage items: add, reject duplicates and unknown sections, reorder (partial orders rejected), hide, and remove without deleting the manga.
- The promo link rejects `//evil.example`, `javascript:` and `ftp:`, and accepts `/premium`.
- Site settings save and appear on the site. The Instagram handle is normalised to `@handle`. The logo upload is stored. Invalid values are rejected. The change is logged.
- Admin searches (users, genres, community) treat `%` and `_` literally.
- Unknown setting keys (for example `APP_KEY`) are never stored.
- The activity log drops credential-like keys (`password`, `new_password`, `remember_token`, `API_KEY`), including nested ones.

### Community (`CommunityTest.php`, 7 tests)
- Guests can read but are sent to sign-in to post.
- Post content is HTML-escaped (an `<img onerror>` payload renders as text), and only public manga can be linked. Length limits apply.
- In approval mode, posts are pending and visible only to their author.
- Like and save toggle through JSON, and hidden posts can't be liked (404).
- Users can delete only their own posts and comments.
- Staff can hide and delete posts; Readers get 403 on moderation.
- After an action, a foreign `Referer` is never used as a redirect target (no open redirect).

### Admin command (`CreateAdminCommandTest.php`, 2 tests)
- `reed:create-admin` creates a Super Admin with a hashed password taken from `REED_ADMIN_PASSWORD`.
- It rejects weak passwords, unknown roles and existing emails (without `--promote`), and `--promote` changes the role.

### API (`ApiTest.php`, 6 tests)
- Listing returns only public titles with pagination metadata.
- Genre filter, the `slugs` parameter (invalid slugs ignored), and `per_page` clamped to 1–48.
- No internal fields (`metadata_notes`, `created_by`, `deleted_at`) are exposed.
- Draft manga and draft chapters return a JSON 404, even without an `Accept` header.
- `/genres`, `/genres/{slug}/manga` (404 for unknown), `/home`.
- POST and DELETE return 405.

### Unit (`tests/Unit/SupportTest.php`, 3 tests)
- `ImageStore::isManaged` refuses paths outside REED's folders (`../.env`, `manga/../../.env`, absolute Unix and Windows paths).
- PHP size strings (`2M`, `512k`, `1G`, `-1`) are parsed correctly.
- Chapter numbers are formatted as `12`, `12.5` and `0.25`.

## Failures found while writing the tests, and their fixes

| Test | What failed | Fix |
|---|---|---|
| Activity log never stores password fields | `new_password` was kept: the log removed only four exact key names | `ActivityLog::scrub()` now removes any key matching password, secret, token or API/private key, at any depth |
| Search handles non-Latin titles and wildcards | Searching `전지적` found nothing, and `_` matched unrelated titles | Laravel stores JSON with `\uXXXX` escapes and SQLite has no default LIKE escape character. The search now matches both the plain and the escaped form and uses `ESCAPE '!'` (`App\Support\Like`). The same fix was applied to the admin searches. |
| Genres and home endpoints | The test expected a `data` wrapper on `/home` | The test was wrong; it was corrected to match the documented shape |
| Seeding (cover assets) | The seeder saved every image under a `.jpg` name, so the One-Punch Man PNG cover would have been served with the wrong file type. | The seeder now keeps each file's real extension, and the test asserts it. |
| (all seeding tests) | The two tests that run the real seeders copied banner images into the real `storage/app/public` on every run. Found when the file count grew after a test run. | The base `TestCase` now fakes the `public` disk for every test; the stray files were removed. A run now leaves storage unchanged. |

The page output of that failing search test also showed a Blade bug: the "no results" message displayed a raw `@else`, because the directive was written directly after a word. It is fixed, and `test_catalog_search_matches_alternative_titles_and_filters` now asserts the corrected text.

## Not covered by automated tests

These were checked by hand or in the browser instead (see QA_REPORT.md), or not at all:

- JavaScript behaviour (carousel, reader keyboard navigation, bookmarks in `localStorage`, the batched uploader). Checked in Microsoft Edge with Playwright scripts, not in PHPUnit.
- Real chapter artwork, because none exists in the project.
- Email (password reset, verification), because the application sends no email.
