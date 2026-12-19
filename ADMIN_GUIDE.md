# REED admin guide

The admin dashboard is at **`/admin`** (locally `http://localhost:8000/admin`). Sign in with a staff account. Reader accounts can't use the admin sign-in.

## First administrator

No account exists until you create one:

```bash
php artisan reed:create-admin
```

Enter an email, a display name and a password (at least 8 characters, with letters and numbers). The password is typed twice and never shown. To make an existing reader account an Admin / Editor:

```bash
php artisan reed:create-admin --email=reader@example.com --role=admin --promote
```

## Roles

| Can… | Reader | Admin / Editor | Super Admin |
|---|:-:|:-:|:-:|
| Read, bookmark, post in the community | ✓ | ✓ | ✓ |
| Open the admin dashboard | | ✓ | ✓ |
| Create and edit manga, chapters, pages, genres | | ✓ | ✓ |
| Arrange the homepage | | ✓ | ✓ |
| Moderate community posts and comments | | ✓ | ✓ |
| Activate or deactivate Reader accounts | | ✓ | ✓ |
| Move manga to the trash, restore, delete permanently | | | ✓ |
| Change anyone's role; activate or deactivate staff | | | ✓ |
| Edit site settings (name, logo, contact, approval mode) | | | ✓ |

Nobody can deactivate or demote their own account, and the last active Super Admin is always protected. Hidden buttons are only a convenience: the server checks every permission again.

## The layout

- **Sidebar:** Dashboard, Manga, Chapters, Genres, Homepage content, *People:* Community (with a badge counting posts waiting for review) and Users, *System:* Site settings (Super Admin only), Activity log and Admin account. "View the public site" is at the bottom. On narrow screens the sidebar opens from the menu button.
- **Top bar:** page title, breadcrumbs, your name and role, Sign out.
- **Messages:** a green bar confirms a save. When a form has errors, a summary at the top lists them and each field shows its own message.
- **Unsaved changes:** forms keep **Discard** disabled until you change something, and the browser warns you before you leave a page with unsaved changes.
- **Confirmations:** deleting anything asks first. Permanent deletion also asks you to type the manga's title.

## Dashboard

Live counts from the database: published manga (and drafts), published chapters (and drafts), genres, reader and staff accounts, and community posts (and how many await review).

- **Needs attention:** manga without a cover or banner, and manga whose details are only partly verified or unverified.
- **Latest activity:** the newest entries from the activity log.
- **Recently edited manga.**

REED doesn't track page views or reads, so the dashboard doesn't show them.

## Manga

**Manga → Add manga**

| Field | Notes |
|---|---|
| Title | Required |
| URL slug | Leave empty to generate it from the title. The preview shows the final address `/manga/your-slug`. Lowercase letters, numbers and dashes only, and it must be unique (trashed manga count too). |
| Alternative titles | One per line: original-language title, romanisation, abbreviation. The site search matches these too, including Korean and Japanese text. |
| Synopsis | Up to 5,000 characters. Write it yourself or take it from the official source. Never copy text you have no right to. |
| Author, Artist | Leave empty if you don't know. The site shows "Not available" rather than guessing. |
| Format | e.g. "Japanese manga" or "Korean webtoon, based on a web novel" (suggestions appear as you type) |
| First published | Year, 1900 to next year |
| Genres | Tick any number |
| Cover, Banner | JPG, PNG or WebP. Cover up to 4 MB (portrait, about 2:3), banner up to 6 MB (wide). A preview appears after you choose a file; tick "Remove" to clear an existing image. |
| Visibility | **Draft** (only staff can see it) or **Published** (public). |
| Publication status | Ongoing, Completed, On hiatus, Cancelled or Unknown. This describes the series itself, not REED. |
| Source URL | The official page you checked the details against |
| Verification | Verified, Partly verified or Unverified. This is how far the details above were checked. |
| Notes | Private notes about where the details came from. Never shown publicly. |

Saving opens the manga's overview, which has its chapters, its public link and its status.

**Trash.** A Super Admin can **Move to trash**. The manga disappears from the site and the API at once, but nothing is deleted. **Manga → Trash** lists trashed manga with **Restore** and **Delete permanently**. Permanent deletion asks you to type the title, then removes the manga, its chapters, its pages and all its image files. It can't be undone.

## Chapters

**Manga → (a manga) → Add chapter**, or **Chapters** in the sidebar for a list across all manga.

1. Enter the **chapter number**. Decimals such as 12.5 are fine, and each number can be used once per manga. Optionally add a title, the official release date and a short note.
2. Save. The chapter is created as a **draft**, which readers can't see.
3. **Upload the pages**: drag images onto the drop area, or choose files.
   - JPG, PNG or WebP, up to 8 MB each, at most 12,000 px on either side.
   - Files are sorted by name in natural order (`page-2` before `page-10`) and added after any existing pages. Name your files in reading order before uploading.
   - Large selections are sent in batches that fit the server's limits, with a progress bar. If a file is rejected, the message names it and says why.
4. **Reorder** if needed: drag the page cards or use the ↑ ↓ buttons, then select **Save page order**. Delete a single page with its bin button.
5. Select **Publish**. Publishing needs at least one page. **Unpublish** hides the chapter again without deleting anything.

Readers get previous/next links automatically, ordered by chapter number and skipping drafts.

**Only upload pages you have the right to publish.** REED ships with no chapter artwork; see CONTENT_GAPS.md.

**Deleting a chapter** removes its pages and their files permanently.

## Genres

Add, rename and describe genres; the slug is generated from the name. If a genre is still used by some manga, deleting it asks you to confirm that it should be removed from those manga. The manga themselves are not deleted.

## Homepage content

- **Hero carousel** and **Editor's picks:** add a manga to either list, optionally with a short text of up to 240 characters. Drag or use the arrows to change the order, then save the order. Edit an entry to change its text or untick **Show this entry** to hide it without removing it. Only published manga appear on the site, so a draft or trashed manga drops off automatically.
- **Sections and promotion:** switch the Editor's picks, Recently added and genre rows on or off; choose the genre for the **Genre spotlight** row; edit the **Promotion band** (heading, text, button label and button link). The button link must start with `/` (a page on REED) or `https://`.

## Community

- The list shows every post with its status: **Published**, **Pending review** or **Hidden**. Filter by status or search the text and author name.
- Open a post to see its comments. You can **Hide** a post or comment, which removes it from the site for everyone including its author, make it **Published** again, or **Delete** it permanently.
- **Approval mode** (Site settings → "Review new posts before they're published"): new posts stay **Pending** and are visible only to their author until a moderator publishes them.

## Users

- Search by name or email, and filter by role and status.
- A user's page shows their role, status, when they joined and last signed in, how many posts and comments they have written, and their recent posts. Password hashes are never displayed.
- **Deactivate** signs the person out immediately and blocks sign-in until a staff member reactivates them. Their posts stay, but they can't post.
- **Role** (Super Admin only): Reader, Admin / Editor or Super Admin.

## Site settings (Super Admin)

Site name, tagline and description (used in page titles and search previews), logo and favicon (images up to 1 MB), contact email and Instagram handle (shown in the footer), footer note, and community approval mode.

Credentials (database, mail, API keys) are **not** settings. They belong in the server's `.env` file and are never shown in the admin.

## Activity log

Every admin change is recorded with who made it and when: create, edit, publish, upload, reorder, trash, restore, delete, moderate, role and status changes, and settings. Filter by area (Manga, Chapters, Genres, Homepage, Community, Users, Settings, Account). Passwords and other secrets are never written to the log.

## Admin account

Change your display name and email, and change your password (you must enter your current one).

## Troubleshooting

| Problem | Cause and fix |
|---|---|
| Images don't show on the site | Run `php artisan storage:link` once on the server. On hosts without symbolic links (InfinityFree), set `PUBLIC_STORAGE_ROOT=public/storage` in `.env` instead; the InfinityFree installer does this. |
| "Session expired" (419) when saving | The page was open too long. Reload and save again. Your typed text may need to be re-entered. |
| A page upload stops partway | The server's PHP limits are lower than REED's. Raise `upload_max_filesize`, `post_max_size` and `max_file_uploads` in `php.ini`, or upload fewer files at a time. The uploader already adapts to the current limits. |
| "Too many attempts" at sign-in | Five failed attempts in a minute lock that email for a minute. Wait and try again. |
| You locked yourself out | Run `php artisan reed:create-admin --email=you@example.com --role=super_admin --promote` on the server to set a new password. |
