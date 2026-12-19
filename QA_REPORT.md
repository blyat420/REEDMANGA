# REED QA report

**Date:** 19 December 2026
**Build:** Laravel 13.48.0 application, after the final code change of this session.
**Environment:** Windows 11, PHP 8.6.0, `php artisan serve` on 127.0.0.1, Microsoft Edge (Chromium) driven by Playwright.

All browser and HTTP checks ran against a **separate QA database** (`database/qa.sqlite`), migrated and seeded from scratch, so the real `database/database.sqlite` was never written to. The QA admin password was generated randomly, kept outside the project and passed only through the environment. The QA database and the QA uploads were deleted afterwards.

## Summary

| Check | Scope | Result |
|---|---|---|
| Automated tests (PHPUnit) | 70 tests, 558 assertions | **All pass** on PHP 8.6 and PHP 8.3 (see LARAVEL_TEST_REPORT.md) |
| HTTP crawl | 30 public, admin, legacy and API URLs, plus every internal link and asset found on them (46 unique) | **No broken links**; every status code as expected |
| End-to-end flows | 64 scripted steps through the real server: reader, admin and API | **64 / 64 pass** |
| Visual and interaction checks | Public pages at 1440, 768 and 375 px; admin pages at 1440 and 375 px; key interactions | **No issues** in the final run (overflow, broken images, console errors) |
| Template compilation | All 123 compiled Blade views linted with `php -l` | No errors |
| JavaScript syntax | `node --check` on `reed.js` and `admin.js` | No errors |
| Server log | `storage/logs` after all runs | No errors logged |

## 1. HTTP crawl

Each URL was requested, its status checked, and every internal link and asset on the page followed once. Expected results:

| Status | URLs |
|---|---|
| 200 | `/`, `/manga` (plain, search, no-results search, combined filters, page 2), `/popular`, `/genres`, `/genres/fantasy`, two detail pages, `/bookmarks`, `/premium`, `/help`, `/terms`, `/privacy`, `/community`, `/login`, `/register`, `/admin/login`, `/api/v1/manga`, `/api/v1/manga/solo-leveling`, `/api/v1/genres`, `/api/v1/home` |
| 404 (correct) | an unknown genre, the draft entry `/manga/shokunin-unverified`, an unknown manga, `/manga/solo-leveling/chapter/1` (no chapters published), an unknown legacy page `/orv.html`, an unknown API manga, an unknown path |
| 302 | `/admin` → `/admin/login` for guests |
| 301 | `/index.html` → `/`, `/manga-detail.html?id=sl` → `/manga/solo-leveling` |

Every page was also scanned for leaked error text ("Whoops", stack traces, "Undefined"), and none was found.

## 2. End-to-end flows (64 checks)

Run as real HTTP sessions with cookies and CSRF tokens, uploading the generated fixture images:

- **Reader:**
  - Register, then open the profile: no password value is prefilled.
  - Post in the community: an HTML payload is shown escaped.
  - Like and unlike through JSON, and comment.
  - A Reader gets 403 on `/admin` and `/admin/manga`.
  - A wrong current password is rejected with a message.
  - A guest who tries to post is sent to sign-in.
  - A bad sign-in shows the generic error.
- **Admin pages:** sign-in goes to the dashboard. All 16 admin screens return 200, including filtered lists.
- **Manga:**
  - Create with a cover and banner. The public page appears, and search finds the manga by an alternative title.
  - A fake image and a bad slug are rejected.
- **Chapters:**
  - Create a chapter; it can't be published without pages.
  - Upload 3 pages through the JSON uploader; they are saved in natural filename order (page-01, page-02, page-10).
  - A non-image file and an oversized image get 422.
  - Reordering is saved; a partial reorder is rejected.
  - A draft chapter answers 404; once published it is readable, its images load, the API returns 3 pages, and the detail page lists it.
  - The reader shows the next-chapter link. A duplicate chapter number is rejected.
- **Homepage:** a new pick appears on the homepage. A protocol-relative promo link (`//…`) is rejected.
- **Trash:** a trashed manga answers 404 on the site and in the API; after restoring, it is visible again.
- **Moderation:** a hidden post disappears from the public page. A deactivated Reader is signed out on their next request.
- **Activity log:** actions are recorded, and no password text appears in it.

## 3. Visual and interaction checks

Playwright opened every public page at desktop (1440 × 900), tablet (768 × 1024) and mobile (375 × 812), and the admin screens at desktop and mobile. For each page it:

- took full-page screenshots;
- failed on any horizontal overflow (document wider than the viewport);
- failed on any broken image (loaded with zero width), ignoring hidden ones;
- failed on any JavaScript console error. 404 messages from the intentional 404 pages were filtered out.

It also exercised these interactions:

- toggling a bookmark, then seeing it on the Bookmarks page (built from `localStorage` and the API);
- reading a chapter, then seeing the "Continue reading" rail on the homepage;
- moving to the next chapter with the → key;
- the carousel's next button;
- registering, posting and liking through `fetch`;
- opening the mobile navigation.

The screenshots were then reviewed by eye.

### Bugs found by QA, all fixed and re-verified

| # | Found by | Problem | Fix |
|---|---|---|---|
| 1 | Crawl | A missing genre returned 200 with an empty page | Now a 404 with genre suggestions (`catalog/genre-missing`) |
| 2 | Flows | Admin sign-out from the dashboard went to the public home page | The logout form sends `from=admin` and returns to the admin sign-in |
| 3 | Flows | The genre description field allowed 300 characters while the server allowed 1,000 | The form now matches the server |
| 4 | Flows | Promo links like `//evil.example` were accepted (protocol-relative, an open redirect) | The validation now requires `/path` or `http(s)://` |
| 5 | Flows | Uploaded images used absolute URLs built from `APP_URL`, so they broke on any other host or port | The `public` disk now uses root-relative `/storage/...`; the API makes them absolute |
| 6 | Review of the upload path | Pages beyond PHP's `max_file_uploads` (default 20) or `post_max_size` were silently dropped | `UploadLimits` reads the limits; the uploader sends batches that fit them |
| 7 | Visual (375 px) | Admin tables made the whole page scroll sideways | The table wrapper contains its overflow; grid items can shrink (`min-width: 0`) |
| 8 | Visual (desktop) | The hero text of two slides overlapped during the crossfade | The outgoing slide hides at once and the new one fades in |
| 9 | Visual (375 px) | The carousel arrows overlapped the hero's Bookmark button, because the content was taller than the fixed-height hero | Slides now share one grid cell, so the hero grows with its content; the controls sit below the buttons |
| 10 | Visual (768 px) | The header lost its side padding (a padding shorthand overrode `.container`) | Vertical-only padding; the other `.container` combinations were checked |
| 11 | Visual (desktop) | The catalog and other `.page` layouts sat 24 px out of line with the header, for the same reason | Same fix |
| 12 | Visual (375 px) | The reader header title shrank to "Chapter 1:…" | On small screens the chapter's own title is hidden (the chapter select shows it); the series name gets an ellipsis |
| 13 | Visual (desktop) | The admin menu button showed on desktop, where the sidebar is always visible | Hidden above 900 px |
| 14 | Unit test | Korean and Japanese alternative titles couldn't be found by search, and `%` and `_` acted as wildcards on SQLite | See LARAVEL_TEST_REPORT.md; fixed for the public, API and admin searches |
| 15 | Test output | The "no results" message showed a raw `@else` | Fixed and asserted in a test |
| 16 | Unit test | The activity log kept keys like `new_password` | Credential-like keys are now removed at any depth |

After the last fix, the QA database was rebuilt and the crawl, the flows (64/64) and the visual run (no issues) were repeated from scratch.

## 4. Accessibility review

Checked in the markup and in the browser, not with an automated WCAG scanner:

- A skip link to `#main` on every page. Landmarks: `header`, `nav` with labels, `main`, `footer`.
- One `h1` per page and a logical heading order. Card titles are `h3` inside sections with an `h2`.
- Every form field has a visible `<label>`. Field errors appear next to the field, and admin forms also list them in a summary at the top. `aria-describedby` ties hints and errors to their inputs on the registration, password, profile, manga, chapter and genre forms; the remaining forms (settings, homepage, account) show errors next to the field without that link, which is a small follow-up.
- A visible focus ring (2 px gold outline) on every interactive element, including the hidden file inputs, through their labels.
- Icon-only buttons have `aria-label`. Bookmark toggles use `aria-pressed`. Toasts use an `aria-live` region.
- The carousel is manual only (no autoplay). Inactive slides are `inert` and `aria-hidden`, and each slide is labelled "1 of 3: title".
- The reader works with ← and → keys, shows a page counter, and every page image has alt text ("Series title, Chapter 1, page 3 of 18").
- `prefers-reduced-motion` turns off transitions and smooth scrolling.
- Colour contrast, computed with the WCAG formula: body text #eceef3 on #0c0f16 is 16.5:1, secondary text #a7adbb 8.5:1 (7.7:1 on cards), faint text #8a91a3 6.1:1 (5.5:1 on cards), and gold text 11.5:1. Dark text on gold buttons is 11.0:1. All pass WCAG AA, and all but the faint text pass AAA.
- Standard buttons and icon buttons are 44 px tall, including the carousel arrows. Two exceptions fall below the 44 px guideline: small buttons (`.btn-sm`, 36 px, used for secondary actions such as "Sign in" in the header) and the carousel dots (28 px hit area; the 44 px arrows next to them do the same job). Enlarging them is a small follow-up.

**Not done:** a screen-reader pass with NVDA or VoiceOver, and an automated axe or Lighthouse audit. Both are recommended before launch.

## 5. Browsers

Only Microsoft Edge (Chromium engine) was tested, through Playwright. The CSS uses widely supported features (grid, custom properties, `:has()` for one focus style that degrades gracefully, `inert`). Firefox and Safari have not been tested and should be checked by hand.

## 6. Content update after QA (19 December 2026)

After the owner's answers (CONTENT_GAPS.md section 1), the existing database was backed up to `C:\jml\REEDMANGA-db-backup-2026-12-19-before-owner-confirmations.sqlite` and updated by a one-time script, which records each change in the activity log:
- The three confirmed titles were marked verified, and Nano Machine got its year.
- The draft entry `shokunin-unverified` became the published record `attack-on-titan`. Its meme banner was removed, and the section 1 crawl result for `/manga/shokunin-unverified` (404) now refers to a URL that no longer exists.

Re-checked on a copy of the updated database:
- All of these return the expected codes: `/`, `/manga` (10 titles), `/manga/attack-on-titan`, `/manga/nano-machine`, a search for 進撃の巨人, `/api/v1/manga/attack-on-titan`, `/genres/fantasy`, `/manga/shokunin-unverified` (404), and `/manga-detail.html?id=skn` (301 to Attack on Titan).
- The new detail page was screenshotted at 1440 and 375 px, with no overflow and no console errors.
- Both test suites pass.

### Covers (19 December 2026)

At the owner's request, the five WEBTOON series got the official poster images from their WEBTOON pages as covers. The images were checked as valid JPEGs with nothing hidden after the image data, then added to the seed assets. In the existing database (backed up first to `C:\jml\REEDMANGA-db-backup-2026-12-19-before-covers.sqlite`), they were added only to records without a cover.

On a copy of the database, the homepage, the browse page (1440 and 375 px), `/manga/lookism` and `/manga/nano-machine` loaded without broken images, failed requests, console errors or horizontal overflow.

Later the same day, One-Punch Man, Solo Leveling, Chainsaw Man and Attack on Titan got their volume 1 covers from Wikipedia. They went through the same checks, with a second database backup at `C:\jml\REEDMANGA-db-backup-2026-12-19-before-covers-2.sqlite`. Before updating notes, the script confirmed that nobody had signed in or made admin changes; one Super Admin account existed but had never signed in.

These volume covers are taller (2:3) than the 3:4 cover frame, and the old crop cut off their title logos. `.cover img` is now anchored to the top, and the browse grid and `/manga/chainsaw-man` (at 2× density) were re-checked. Finally, the owner supplied the Boruto: Two Blue Vortex volume 1 cover, which was added the same way (backup `C:\jml\REEDMANGA-db-backup-2026-12-19-before-boruto-cover.sqlite`). All ten titles have covers.

### MySQL and the InfinityFree deploy (19 December 2026)

- **MySQL:** the full suite (70 tests, 540 assertions) passes on MariaDB 10.11 under PHP 8.3 and 8.6. The server was set to default to MyISAM, as InfinityFree's is, and all 21 tables were still created as InnoDB because of `DB_ENGINE=InnoDB`.
- **Deploy rehearsal:** the build from `deploy/infinityfree/build.php` was served by XAMPP Apache (PHP 8.3) with the same `htdocs` layout as InfinityFree.
  - The installer reported a wrong database password and a password without numbers, and changed nothing on either attempt.
  - A real install loaded 10 titles and a Super Admin, wrote `.env` and deleted itself.
  - Every public page, the API, Japanese search, all 10 covers, admin sign-in and a cover upload into `public/storage` worked, with no failed requests or console errors.
  - `/.env`, `/vendor/autoload.php`, `/composer.json`, `/artisan`, `/storage/logs/laravel.log` and the used installer answered 404. Dot-files answered 403, and a PHP file and an HTML file planted in `public/storage` answered 403 without running.
  - `/manga/` redirected to `/manga`, not to a `/public/...` address.
  - The rehearsal found that the server could hand out `.htaccess` files when its own configuration doesn't forbid them. `public/.htaccess` and the uploads folder now refuse dot-files themselves.

### Top titles of 2025 (20 December 2026)

At the owner's request the catalog grew from 10 to 20 titles (10 manga, 10 manhwa). It also gained four genres: Historical, Romance, Sports and Thriller. CONTENT_SOURCES.md lists how each title was chosen and where its facts come from.

- **Local database:** backed up to `C:\jml\REEDMANGA-db-backup-2026-12-20-before-top-2025.sqlite`, then `db:seed --class=CatalogSeeder` added the ten titles. The original ten rows were not changed.
- **Tests:** 70 tests, 558 assertions pass. They now check:
  - 20 published titles with covers
  - One Piece and Mirae's Antique Shop credits
  - a search by Korean title
  - the Sports genre page
- **Local browser check** (desktop and mobile): `/manga`, `/manga/the-swordmasters-son`, `/manga/solo-leveling-ragnarok` and `/genres/sports` returned 200, with no broken images, no horizontal overflow and no console errors. The square Swordmaster's Son cover is cropped to the frame, and the face stays visible.
- **Live site:**
  - The new data and images were uploaded, and `deploy/infinityfree/add-catalog-titles.php` ran once under a random name. It reported 10 titles and 4 genres added, then deleted itself, and a second request got 404. A rehearsal on a copy had added 10 titles on the first run and 0 on the second, and left the original rows unchanged.
  - On https://reedbyjamalism.freedev.app, these all returned 200 with no broken images, failed requests or console errors:
    - both pages of `/manga` (20 titles)
    - all ten new title pages
    - the four new genre pages
  - The API reported 20 titles, the search for 검술명가 found The Swordmaster's Son, and the admin activity log shows the ten additions.

## 7. What QA could not verify

- **Real chapter artwork:** the project has none. Readers and the uploader were tested only with generated fixture images.
- **Production hosting:** HTTPS, the real domain and real PHP limits on the host. The InfinityFree deploy was rehearsed locally (see below), not yet on the real host.
- **Email:** the application sends none.
- **Load:** no performance or load testing was done.
