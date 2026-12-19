# REED project audit

**Date:** 19 December 2026
**Subject:** the original REED static prototype, and what this rework did about each finding.
**Original files:** preserved unchanged in `legacy/static-prototype/`. A zip of the whole project as it was received is at `C:\jml\REEDMANGA-original-backup-2026-12-19.zip`, outside the project folder.

## What was received

11 static HTML pages (`index`, `manga-list`, `popular`, `genre`, `manga-detail`, `reader`, `login`, `profile`, `bookmark`, `premium`, `community`), one stylesheet (`css/style.css`, 779 lines), two scripts (`js/main.js`, `js/data.js`) and seven images:

- four banners in `image/`: `TWAF.png`, `TGED.png`, `LKSM.png`, `SKN.png`;
- `image front.png`, `background back.png` and `vaga.jpg`.

There was no backend, build step, tests or documentation. All content was hard-coded in `js/data.js`.

## Findings

Severity: **Critical** = security or a misleading claim to users; **High** = invented content or a broken core feature; **Medium** = quality, accessibility or maintainability.

### Security and honesty

| # | Severity | Finding (evidence) | Resolution |
|---|---|---|---|
| 1 | Critical | **Stored XSS pattern in the community page.** Text typed into the post box was inserted as HTML: `community.html:88-92` builds `<p class="post-text">${p.text}</p>` and calls `insertAdjacentHTML`. `innerHTML` with data was used in 7 files. | Posts and comments are stored on the server and printed with Blade's escaping. The public JS builds nodes with `textContent` only. A test posts an `<img onerror>` payload and checks that it renders as text. |
| 2 | Critical | **Fake sign-in.** `login.html:450` accepted any username with the hard-coded password `reed123`, and the page displayed that password (`login.html:333, 408, 427`). The page implied a working account system. | Real Laravel session authentication with bcrypt hashing, rate limiting, generic error messages, and separate reader and admin sign-ins. No password appears anywhere in the code or the pages. |
| 3 | Critical | **A password prefilled in the HTML.** `profile.html:57`: `<input id="password" type="password" value="reed123456" />`. | The profile page has empty password fields only. Changing a password requires the current one. A test checks that no password field has a value. |
| 4 | Critical | **Fake checkout.** `premium.html:53-54` showed "Redirecting to checkout for Premium Basic..." and "...REED Premium +..." toasts, with no checkout behind them. | The Premium page lists planned features only, marked "Planned · price not set", with disabled buttons and a plain statement that subscriptions are not open. No prices were invented and there is no payment flow. |
| 5 | High | **No authorisation model.** Anyone could open any page; the "admin" idea didn't exist. | Roles (Super Admin, Admin / Editor, Reader), Gates, Policies and middleware, all checked on the server. Hidden buttons are only cosmetic. Covered by 7 access-control tests. |

### Invented content presented as fact

| # | Severity | Finding (evidence) | Resolution |
|---|---|---|---|
| 6 | High | **Lorem Ipsum** synopses and text (`index.html`, `js/data.js`, `js/main.js`). | Removed. Synopses are original summaries of the officially published premise. Where none was written, the site says "A synopsis for this series has not been added yet". |
| 7 | High | **Placeholder credits:** "Author1", "Artist1" (`js/data.js`). | Real credits, checked against WEBTOON, VIZ and Yen Press (see CONTENT_SOURCES.md). Unknown fields are left empty and shown as "Not available". |
| 8 | High | **Invented ratings:** every title had `rating: "5.0"` (`js/data.js:16, 31, …`). | Removed. REED has no rating system, so no ratings are shown. |
| 9 | High | **Invented view counts:** the popular list generated them as `277021 - i*8210` (`js/main.js:112`). | Removed. The Popular page shows editor's picks and "Most discussed" (a real count of community posts) and says that REED doesn't count views. |
| 10 | High | **Invented update times:** every chapter row said "CHAPTER 101 · 2 hours ago" (`js/main.js:101-103`, `manga-detail.html`). | Removed. Chapters show only real data: number, title, official release date if known, and when they were published on REED. |
| 11 | High | **Titles that don't exist.** The banners were paired with invented names: "When A Tyrant Falls" (TWAF.png), "The Grin Eats Dread" (TGED.png), "Last Knight of the Sunken Moon" (LKSM.png), "Night's Marionette" (NM) and "Shokunin" (SKN.png). | Each abbreviation was matched to the real series it most likely refers to: The World After the Fall, The Greatest Estate Developer, Lookism, Nano Machine. **The owner confirmed all four on 19 December 2026.** The owner also identified SKN as *Shingeki no Kyojin*, now a sourced Attack on Titan record. See CONTENT_SOURCES.md. |
| 12 | High | **Gradient blocks posing as manga pages.** `reader.html:70` drew 520 px coloured gradients as "pages". | Removed. The reader shows only page images an admin has uploaded. A chapter without pages can't be published, and the reader says plainly when artwork is missing. No banner is reused as a page. |
| 13 | High | **Fabricated community posts.** The page rendered a hard-coded `seedPosts` array (`community.html:33`) as if real readers had written it. | The community starts empty and shows only real posts from real accounts. Like and comment counts come from the database. |

### Functionality

| # | Severity | Finding | Resolution |
|---|---|---|---|
| 14 | High | Search, filters, genre pages, the reader and bookmarks were partly mocked or depended on hard-coded arrays. | Server-side search over titles and alternative titles (including Korean and Japanese text), filters, sorting and pagination, shared by the site and the API. The reader has previous/next links, keyboard navigation, progress and retry. Bookmarks and history are kept in `localStorage` and rendered from the API. |
| 15 | High | Sign-up was not implemented ("Sign up isn't wired up in this prototype", `login.html:427`). | Working registration with validation. |
| 16 | Medium | Navigation partly through `onclick` / `location.href` (6 places) instead of links. | Real `<a href>` links throughout; old `.html` URLs redirect with 301. |
| 17 | Medium | No content management: every change meant editing JS. | Admin dashboard for manga, chapters and pages, genres, homepage, community, users, settings and the activity log. |

### Accessibility and design

| # | Severity | Finding | Resolution |
|---|---|---|---|
| 18 | Medium | The prototype had no `<img>` elements: all artwork was CSS backgrounds, so screen readers got nothing. | Covers, banners and pages are `<img>` with alt text. Decorative art is marked `aria-hidden`. |
| 19 | Medium | No skip link on any page; no `h1` on `manga-detail.html` and `profile.html`; only 3 `aria-label`s across 11 pages, so most icon buttons were unlabelled. | Skip link, landmarks, one `h1` per page, visible focus rings, `aria-label` and `aria-pressed`, live-region toasts, reduced-motion support. See QA_REPORT.md. |
| 20 | Medium | An inconsistent visual language: six different corner radii with no system, gradient fills standing in for artwork, uppercase labels. | A documented design system (DESIGN_SYSTEM.md): dark editorial palette, one accent, a radius scale, sentence case, no fake artwork. |
| 21 | Medium | File names with spaces (`image front.png`, `background back.png`), with unclear origin. | Not used by the new site; kept only in the legacy folder. Their provenance is listed in CONTENT_GAPS.md. |

### Rights

| # | Severity | Finding | Resolution |
|---|---|---|---|
| 22 | High | `vaga.jpg` appears to be artwork from *Vagabond* (Takehiko Inoue), a copyrighted work unrelated to the catalog. The four banners are presumably fan or promotional art of copyrighted series, with no licence on record. | The owner approved using the prototype images (19 December 2026), so the three series banners stay. They are used as banners only, never as chapter pages. `SKN.png` (a cat meme) and `vaga.jpg` are not shown because they don't depict any catalog title. At the owner's request (19 December 2026), the five WEBTOON series use the official poster images from their WEBTOON pages as covers. One-Punch Man, Solo Leveling, Chainsaw Man and Attack on Titan use their volume 1 covers from Wikipedia, and the owner supplied the Boruto: Two Blue Vortex cover. Sources are in CONTENT_SOURCES.md. No chapter pages were downloaded. |

## Architecture decision

The first brief asked to keep the site static. The second brief superseded that and asked for a Laravel backend with an admin dashboard. The project is now a Laravel 13 application (see LARAVEL_ARCHITECTURE.md). The static prototype is kept in `legacy/` for reference, and its URLs redirect to the new pages.

## Remaining work

See CONTENT_GAPS.md for content the owner must supply or confirm, and the "Known limitations" section of LARAVEL_ARCHITECTURE.md for technical follow-ups. The most important are:

1. ~~Confirm the title matches and banner rights~~: done by the owner on 19 December 2026.
2. Supply chapter artwork when ready (none exists yet; file guide in CONTENT_GAPS.md).
3. Add password reset by email once a mail service is configured.
4. Run the test suite on MySQL before production.
