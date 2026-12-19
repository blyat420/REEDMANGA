# REED. — Manga Reading Platform (Prototype)

A front-end recreation of the REED. Figma design: a dark, gold-accented manga
reading site with browsing, a mock login flow, bookmarks, community posts,
premium plans, and a chapter reader. Built as a static site — plain
HTML / CSS / vanilla JS, no build step or backend required.

## How to view it

Just open `index.html` in a browser, or serve the folder with any static
file server, e.g.:

```
npx serve .
```

or

```
python3 -m http.server 8000
```

then visit `http://localhost:8000`.

## Pages

| File                 | Purpose                                             |
|----------------------|------------------------------------------------------|
| `index.html`         | Home — featured carousel, trending, latest manga, genres |
| `manga-list.html`    | Full catalog grid (also handles search results)     |
| `popular.html`       | Ranked/popular grid with view counts                |
| `genre.html`         | Manga filtered by genre (`?g=FANTASY`)              |
| `manga-detail.html`  | Single manga page — synopsis, chapters, bookmark     |
| `reader.html`        | Chapter reader with prev/next navigation             |
| `login.html`         | Login screen with validation demo                    |
| `profile.html`       | Account settings (nickname, email, bio, photo)       |
| `bookmark.html`      | Signed-in user's saved manga                         |
| `premium.html`       | Subscription plans                                   |
| `community.html`     | Community feed with like / comment / save actions    |

## Notes on the prototype

- **Login is simulated**, not real auth. Enter any username with the
  password `reed123` to "sign in" (state is kept in `localStorage`).
  Any other password shows the wrong-password state from the mockup.
- **Bookmarks** are saved to `localStorage` so the Bookmark page reflects
  whatever you've bookmarked from a manga detail page.
- **Manga cover art** is CSS-gradient placeholders (no copyrighted artwork
  is included), styled to loosely match the mood of each title in the
  mockups. Swap in real cover images by editing the `.cover` styles or
  replacing the gradient divs in `js/main.js` / `js/data.js`.
- **Pagination** is illustrative — clicking through pages doesn't load new
  data since this is a front-end-only prototype.
- All manga data lives in one place: `js/data.js` — edit that file to
  add titles, change genres, synopses, chapter counts, etc.

## Structure

```
reed/
├── index.html
├── manga-list.html
├── popular.html
├── genre.html
├── manga-detail.html
├── reader.html
├── login.html
├── profile.html
├── bookmark.html
├── premium.html
├── community.html
├── css/
│   └── style.css
└── js/
    ├── data.js
    └── main.js
```
