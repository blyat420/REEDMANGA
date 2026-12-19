# REED design system

REED is for people deciding what to read next and then reading it, often at night and often on a phone. The design is a **dark editorial** reading room: deep ink surfaces that let cover art carry the colour, one warm gold accent kept for the main action, and type that stays out of the way of the pages.

- **Public site:** `public/css/reed.css`
- **Admin:** `public/css/admin.css`, with the same palette and type, tuned for dense screens.

## Principles

1. **Artwork leads, the interface steps back.** The palette is near-monochrome so covers and banners provide the colour. Where there is no artwork, the placeholder is honest: the title's initials and "Artwork not added yet", never a borrowed image or a gradient pretending to be art.
2. **One bold moment per page.** On the home page it's the hero carousel. Elsewhere it's the page title. Gold marks the single primary action in a view, not decoration.
3. **Say only what is true.** No invented ratings, view counts, "hot" badges or update times. Empty states explain what's missing and what to do next.
4. **Reading first.** The reader has no chrome beyond a slim bar, keyboard navigation and a progress line, and pages run edge to edge on mobile.
5. **Accessible by default:** contrast above WCAG AA, visible focus, real labels, keyboard paths, and reduced motion respected.

## Colour

| Token | Hex | Use |
|---|---|---|
| `--ink` | #0c0f16 | Page background |
| `--ink-2` | #0f131b | Sunken areas, footer |
| `--panel` | #161b26 | Cards, panels, hero |
| `--panel-2` | #1b2130 | Raised controls (inputs, secondary buttons) |
| `--panel-3` | #222a3b | Hover on raised controls |
| `--line` | #2a3244 | Control borders |
| `--line-soft` | #1f2533 | Dividers, card borders |
| `--gold` | #f2c33c | The primary action, the active nav item, the focus ring, the logo |
| `--gold-hover` | #ffd766 | Hover on gold |
| `--gold-ink` | #1a1406 | Text on gold |
| `--text` | #eceef3 | Body text, headings |
| `--text-2` | #a7adbb | Secondary text |
| `--text-3` | #8a91a3 | Meta text, hints |
| `--success` / `--warning` / `--danger` | #4cc38a / #f0a54a / #f07068 | Status badges and alerts, each with a 12% tint background |

Contrast on `--ink`, computed with the WCAG formula: text 16.5:1, text-2 8.5:1, text-3 6.1:1, gold 11.5:1. Text on gold buttons is 11.0:1.

**Status colours stay consistent everywhere:** Ongoing is green, Completed soft blue (#8fb4ff), On hiatus amber, Cancelled red, Unknown neutral.

The admin uses the same values under shorter names (`--bg`, `--sidebar` #111722, `--card`, `--elev`, `--elev-2`) and adds `--info` #7aa7ff for neutral notices.

## Typography

| Role | Family | Weights |
|---|---|---|
| Headings, logo, buttons | **Poppins** | 600, 700, 800 (hero) |
| Body, forms, meta | **Inter** | 400, 500, 600 |

| Token | Size | Use |
|---|---|---|
| `--fs-xs` | 12 px | Badges, meta, hints |
| `--fs-sm` | 13 px | Secondary text, small buttons |
| `--fs-base` | 15 px | Body (line-height 1.6) |
| `--fs-md` | 17 px | Lead text, mobile nav |
| `--fs-lg` | 20 px | Card group titles, mobile section heads |
| `--fs-xl` | 26 px | Section headings |
| `--fs-2xl` | 34 px | Page titles |
| `--fs-hero` | clamp(32 → 56 px) | Hero title only |

Rules:
- **Sentence case** everywhere: buttons, headings, labels. No all-caps labels or eyebrow text.
- The hero and series titles use `text-wrap: balance`; text blocks are limited to about 52–64 characters per line (`max-width` in `ch`).
- Numbers in counters and page indicators use tabular figures.

## Space

A 4/8 px rhythm: `--s-1` 4 · `--s-2` 8 · `--s-3` 12 · `--s-4` 16 · `--s-5` 20 · `--s-6` 24 · `--s-8` 32 · `--s-10` 40 · `--s-12` 48 · `--s-16` 64.

- **Container:** max 1280 px, with 24 px side padding (16 px under 640 px).
- **Sections:** 64 px apart (48 px on mobile).
- **Layout rule:** never use a padding shorthand on an element that also has `.container`, because it erases the side padding. Use `padding-top`/`padding-bottom`. This caused two layout bugs during QA.

## Shape

The corner radius grows with the size of the surface. It is not one value for everything.

| Token | Radius | Use |
|---|---|---|
| `--r-xs` | 4 px | Badges, tags |
| `--r-sm` | 6 px | Buttons, inputs |
| `--r` | 10 px | Cards, covers, panels |
| `--r-lg` | 16 px (admin 14) | Hero, large panels |

Elevation comes from a border plus a slightly lighter surface, not from drop shadows. The only shadows are on floating layers: toasts, the mobile nav and the hero controls.

## Components (public)

| Component | Classes | Notes |
|---|---|---|
| Buttons | `.btn` + `.btn-primary` (gold), `.btn-secondary`, `.btn-ghost`, `.btn-danger`; `.btn-sm`, `.btn-block`; `.icon-btn` | 44 px tall (small 36 px), visible focus ring, verb-first labels ("View series", "Save changes") |
| Badges and tags | `.badge`, `.badge-ongoing` / `-completed` / `-hiatus` / `-cancelled` / `-unknown`, `.tag` | A badge is a status, with a coloured dot. A tag is a genre link. |
| Cover | `.cover`, `.fallback-art` | 2:3 ratio. The fallback is a hue derived from the title, its initials and "Artwork not added yet". |
| Manga card | `.manga-card` | Cover with a bookmark toggle, title (`h3`), status badge, latest chapter, genres. The whole card is clickable through the title link. |
| Hero carousel | `.hero`, `.hero-slide`, `.hero-controls` | Manual only: arrows, dots, ← →, swipe. No autoplay. Slides share one grid cell so the hero grows with its content. |
| Filters | `.filter-bar` | Search, genre, status, sort; collapses to 2 columns on mobile |
| Forms | `.field`, `.input`, `.select`, `.textarea`, `.check`, `.counter`, `.field-error`, `.password-wrap` | Visible labels, hints under fields, errors in red directly under the field, a show/hide password toggle, character counters |
| Notices | `.notice`, `.notice-success`, `.notice-error` | Inline messages |
| Toast | `.toast-region`, `.toast` | Top-right under the header, `aria-live="polite"`, dismissed automatically (4.5 s, or 7 s for errors) or with its close button |
| Empty state | `.empty-state` | Icon, a heading saying what's missing, one sentence on what to do, one or two actions |
| Skeleton | `.skeleton`, `.skeleton-card` | Only for content loaded by JavaScript (bookmarks, history) |
| Pagination | `.pagination` | Previous, numbered pages, next; the current page has `aria-current` |
| Detail | `.detail-hero`, `.facts`, `.chapter-list`, `.related-list` | Facts show "Not available" instead of guesses |
| Reader | `.reader-bar`, `.reader-progress`, `.reader-strip`, `.reader-page`, `.page-counter`, `.reader-end` | A slim sticky bar, a gold progress line, pages with a loading and retry state, end-of-chapter navigation |
| Community | `.composer`, `.tabs`, `.post`, `.post-actions`, `.comments` | Like and save are toggle buttons with `aria-pressed` |
| Premium | `.plans`, `.plan`, `.compare` | Planned features are marked with a clock icon and "Planned"; no prices |

### Admin components

The shell has a sidebar (248 px, collapsing under 900 px) and a top bar with breadcrumbs. Other components: stat cards (`.stat`), data tables (`table.data` in a `.table-wrap` that scrolls on its own), filters, form sections with a sticky action footer, an image field with preview, the chapter-page dropzone with a progress queue, a page grid with drag handles and ↑ ↓ buttons, a sortable list for homepage items, tabs, alerts and an error summary.

Behaviour shared by all admin forms:
- **Discard** stays disabled until something changes.
- Leaving the page with unsaved changes asks first.
- Submit buttons show a loading state and can't be pressed twice.
- Destructive actions confirm, and permanent deletion asks you to type the name.

## Iconography

A small set of 1.8 px stroke line icons, drawn as inline SVG paths in `components/icon.blade.php` (`<x-icon name="bookmark" />`). They are 20 px in buttons, `aria-hidden` and never the only label. Icon-only buttons carry an `aria-label`.

## Motion

- Durations: 160 ms (`--dur`) for hover and focus changes; 200–320 ms for the hero fade and the mobile nav.
- Easing: `cubic-bezier(.2, .7, .2, 1)`.
- Only `opacity`, `transform` and colours are animated, so layout never moves.
- No scroll-triggered animations and no autoplay.
- `prefers-reduced-motion: reduce` cuts all transitions to effectively zero and disables smooth scrolling.

## Breakpoints

| Width | Changes |
|---|---|
| ≤ 1100 px | The filter bar becomes 3 columns with search on its own row, the detail page's side column drops below the main column, the footer becomes 2 columns, and the plans stack |
| ≤ 900 px | Hamburger navigation, search moves to its own row, the hero text sits over a darker full-bleed image, the admin sidebar becomes a drawer |
| ≤ 640 px | 2-column card grid, 16 px gutters, smaller headings, carousel controls span the width under the buttons, compact reader bar |
| ≤ 380 px | Smaller logo; hero buttons go full width |

Verified with no horizontal overflow at 1440, 768 and 375 px (QA_REPORT.md).

## Writing

- Name things the way readers would: "Bookmarks and history", not "Saved items store".
- Buttons say what happens: "Save changes", "Publish", "Move to trash", "Read on the official site".
- Errors say what's wrong and how to fix it, without blame: "Use a JPG, PNG or WebP image."
- Empty states direct, not apologise: "No chapters on REED yet. Bookmark this series to find it again when chapters arrive."
- Never claim what isn't true: "Planned · price not set", "REED doesn't count views".
