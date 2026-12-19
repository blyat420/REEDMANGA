# REED API v1

A public, read-only JSON API for the catalog. The site's own JavaScript uses it to fill the bookmarks and reading-history lists, and it can serve a future mobile app.

- **Base URL:** `https://your-domain/api/v1` (locally `http://localhost:8000/api/v1`)
- **Methods:** `GET` only. Any other method returns `405`.
- **Authentication:** none. The API exposes only content that is already public on the website.
- **Rate limit:** 120 requests per minute per IP address. Past that, the API returns `429` with a `Retry-After` header.
- **Errors:** always JSON, for example `{"message": "Manga not found."}` with status `404`.
- **Dates:** ISO 8601 in UTC, for example `2026-12-19T12:42:40+00:00`.
- **Image URLs:** absolute.

## What the API never returns

- Draft manga, manga scheduled for the future, and manga in the trash. They answer `404`, as if they did not exist.
- Draft chapters.
- Admin-only fields: `metadata_notes`, `created_by`, `updated_by`, `deleted_at` and internal ids.
- Anything about users, community posts, settings or the activity log.

## Endpoints

| Method and path | Returns |
|---|---|
| `GET /manga` | Paginated list of published manga, with search, filters and sorting |
| `GET /manga/{slug}` | One manga with its published chapters |
| `GET /manga/{slug}/chapters` | The published chapters of one manga |
| `GET /manga/{slug}/chapters/{number}` | One chapter with its page images and previous/next links |
| `GET /genres` | Genres that have at least one published manga |
| `GET /genres/{slug}/manga` | Paginated manga in one genre |
| `GET /home` | The homepage selections: hero, editor's picks, recently added, genres |

---

### GET /manga

| Query parameter | Values | Default |
|---|---|---|
| `q` | Text matched against the title and alternative titles, case-insensitive. Works with non-Latin titles such as `전지적` or `ワンパンマン`. `%` and `_` are matched literally. At most 100 characters. | none |
| `genre` | A genre slug, for example `fantasy` | all genres |
| `status` | `ongoing`, `completed`, `hiatus`, `cancelled`, `unknown` | any |
| `sort` | `title`, `title_desc`, `recent`, `year_desc`, `year_asc` | `title` |
| `per_page` | 1 to 48. Values outside that range are clamped. | 12 |
| `page` | Page number | 1 |
| `slugs` | A comma-separated list of slugs, for example `lookism,solo-leveling`. Returns only those titles. Invalid slugs are ignored, and at most 100 are used. | none |

Invalid values for `genre`, `status` and `sort` fall back to the defaults instead of causing an error.

Response (shortened):

```json
{
  "data": [ { "...": "manga objects, see below" } ],
  "links": {
    "first": "http://localhost:8000/api/v1/manga?per_page=2&sort=title&page=1",
    "last": "http://localhost:8000/api/v1/manga?per_page=2&sort=title&page=5",
    "prev": null,
    "next": "http://localhost:8000/api/v1/manga?per_page=2&sort=title&page=2"
  },
  "meta": { "current_page": 1, "from": 1, "last_page": 5, "per_page": 2, "to": 2, "total": 10, "path": "...", "links": [] },
  "filters": { "q": "", "genre": "", "status": "", "sort": "title" },
  "sorts": { "title": "Title A–Z", "title_desc": "Title Z–A", "recent": "Recently added", "year_desc": "Release year, newest", "year_asc": "Release year, oldest" }
}
```

### GET /manga/{slug}

The response below is real output from the seeded catalog:

```json
{
  "data": {
    "slug": "the-world-after-the-fall",
    "title": "The World After the Fall",
    "alternative_titles": ["멸망 이후의 세계", "TWAF"],
    "synopsis": "Towers have appeared across the world and summon monsters, ...",
    "author": "singNsong (original web novel); adapted by Undead Ttalgi",
    "artist": "Undead Gamja",
    "format": "Korean webtoon, based on a web novel",
    "release_year": 2022,
    "publication_status": { "value": "hiatus", "label": "On hiatus" },
    "genres": [ { "name": "Action", "slug": "action", "url": "http://localhost:8000/genres/action" } ],
    "images": {
      "cover": null,
      "banner": "http://localhost:8000/storage/manga/2/banner/fc406848-....jpg",
      "card": "http://localhost:8000/storage/manga/2/banner/fc406848-....jpg"
    },
    "fallback": { "initials": "TWA", "hue": 355 },
    "latest_chapter": null,
    "chapters": [],
    "metadata": {
      "source_url": "https://www.webtoons.com/en/action/the-world-after-the-fall/list?title_no=4011",
      "verification": "partial"
    },
    "url": "http://localhost:8000/manga/the-world-after-the-fall",
    "published_at": "2026-12-19T12:42:40+00:00"
  }
}
```

Field notes:

- Missing facts are `null`, never invented. `author`, `artist`, `format`, `release_year` and `synopsis` can all be `null`.
- `images.card` is the cover if there is one, otherwise the banner, otherwise `null`. When it is `null`, draw a placeholder from `fallback.initials` and `fallback.hue` (0–359) the way the website does. Do not substitute unrelated artwork.
- `metadata.verification` is `verified`, `partial` or `unverified`. It says how far the details above were checked against the source (see CONTENT_SOURCES.md).
- `chapters` (detail endpoint only) lists published chapters, newest first, in the chapter format below without `pages`.
- `latest_chapter` is `{ "number": "12.5", "label": "Chapter 12.5", "url": "..." }` or `null`.
- `chapters` appears only on the detail endpoint. List responses leave it out to keep the payload small.

### GET /manga/{slug}/chapters

```json
{
  "manga": { "slug": "qa-test-series", "title": "QA Test Series" },
  "data": [
    { "number": "1", "label": "Chapter 1", "title": "QA Chapter", "synopsis": null, "release_date": null,
      "page_count": 3, "published_at": "2026-12-19T12:43:18+00:00", "url": "http://localhost:8000/manga/qa-test-series/chapter/1" }
  ]
}
```

`number` is a string so that decimal chapters (`"12.5"`) keep their exact value. `release_date` is the official release date the admin entered, or `null` if it is unknown. `published_at` is when the chapter went live on REED.

### GET /manga/{slug}/chapters/{number}

`{number}` may be a decimal, for example `/chapters/12.5`. The example below was recorded during QA using generated test images, not manga artwork.

```json
{
  "manga": { "slug": "qa-test-series", "title": "QA Test Series", "url": "http://localhost:8000/manga/qa-test-series" },
  "data": {
    "number": "1", "label": "Chapter 1", "title": "QA Chapter", "page_count": 3,
    "pages": [
      { "page_number": 1, "url": "http://localhost:8000/storage/manga/11/chapters/1/68b7e8fc-....webp", "width": 480, "height": 720 },
      { "page_number": 2, "url": "http://localhost:8000/storage/manga/11/chapters/1/31179b99-....png", "width": 480, "height": 720 }
    ]
  },
  "navigation": {
    "previous": null,
    "next": { "number": "2", "label": "Chapter 2", "url": "http://localhost:8000/manga/qa-test-series/chapter/2" }
  }
}
```

Pages are in reading order. `width` and `height` are in pixels, so a client can reserve space before each image loads.

### GET /genres

```json
{ "data": [ { "name": "Action", "slug": "action", "description": "Fights, chases and high-stakes physical conflict drive the story.", "manga_count": 7, "url": "http://localhost:8000/genres/action" } ] }
```

`manga_count` counts published manga only. Genres with no published manga are left out.

### GET /genres/{slug}/manga

Takes the same `q`, `sort`, `status`, `per_page` and `page` parameters as `/manga`. It returns the same paginated shape plus a `genre` object describing the genre. An unknown genre returns `404` with `{"message": "Genre not found."}`.

### GET /home

```json
{
  "hero":          [ { "blurb": null, "manga": { "...": "manga object" } } ],
  "editors_picks": [ { "blurb": "A reader who knows how the apocalypse ends.", "manga": { "...": "manga object" } } ],
  "recently_added": [ { "...": "manga object" } ],
  "genres": [ { "...": "genre object" } ],
  "note": "Hero and editors_picks are editorial selections, not rankings by reader activity."
}
```

`hero` and `editors_picks` are chosen and ordered by the REED team in the admin, and include only active items whose manga is public. `recently_added` holds the 8 most recently published manga. REED does not track views or reads, so the API has no popularity or trending ranking.

## Status codes

| Code | When |
|---|---|
| 200 | Success |
| 404 | The manga, chapter or genre does not exist or is not public, or the path is unknown |
| 405 | A method other than GET was used |
| 429 | More than 120 requests in a minute from one IP |
| 500 | Server error. With `APP_DEBUG=false` (required in production), the details are logged on the server and not shown in the response. |

## Examples

```bash
curl "http://localhost:8000/api/v1/manga?genre=fantasy&status=completed&sort=year_desc"
curl "http://localhost:8000/api/v1/manga?q=%EC%A0%84%EC%A7%80%EC%A0%81"        # 전지적
curl "http://localhost:8000/api/v1/manga?slugs=lookism,solo-leveling"
curl "http://localhost:8000/api/v1/manga/solo-leveling/chapters/1"
```

## Versioning

Breaking changes will go to a new prefix (`/api/v2`), so `/api/v1` keeps working. Adding new fields is not treated as a breaking change, so clients should ignore fields they don't recognise.
