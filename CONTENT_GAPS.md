# REED content gaps

What the project owner still needs to **supply**, **confirm** or **decide**. Nothing listed here was filled in with invented content. The site shows an honest empty state or "Not available" instead.

Each item has a check box so it can be tracked.

## 1. Decisions (answered by the owner on 19 December 2026)

- [x] **Four inferred title matches confirmed.** When A Tyrant Falls (WATF) → The World After the Fall; The Grin Eats Dread (TGED) → The Greatest Estate Developer; Last Knight of the Sunken Moon (LKSM) → Lookism; Night's Marionette (NM) → Nano Machine. The first three are now "Verified". Nano Machine stays "Partly verified" for the reasons in section 3.
- [x] **"Shokunin" (SKN) identified** as *Shingeki no Kyojin* (Attack on Titan). The hidden draft was replaced with a published Attack on Titan record with sourced details (CONTENT_SOURCES.md). The old link `/manga-detail.html?id=skn` redirects to it.
- [x] **Chapter pages: none for now.** Every series page shows "No chapters on REED yet" with a link to the official site.
- [x] **Banner rights:** the owner approved using the prototype images. `TWAF.png`, `TGED.png` and `LKSM.png` remain the banners of their series.

## 2. Artwork still missing (optional)

- [ ] **Chapter pages, when you're ready.** Upload them in **Admin → Chapters** (see ADMIN_GUIDE.md). What works best:

  | | |
  |---|---|
  | File type | JPG, PNG or WebP. JPG at about 85% quality is the best size-to-quality choice for scans; PNG suits black-and-white line art with flat tones. |
  | One file per page | For webtoons, split very long strips into several images, each at most 12,000 px tall. |
  | Width | 800–1200 px. All pages of a chapter should share the same width. |
  | Size | Up to 8 MB per file. 300 KB–1.5 MB per page keeps the reader fast on phones. |
  | File names | In reading order, with leading zeros: `001.jpg`, `002.jpg` … `010.jpg`. The uploader sorts by name, and `page-2` also sorts before `page-10`. |
  | Rights | Only pages you may publish: your own work, licensed or public-domain material. |

- [x] **Covers for the five WEBTOON series.** Omniscient Reader's Viewpoint, The World After the Fall, The Greatest Estate Developer, Lookism and Nano Machine now use the official poster image from their WEBTOON pages (480 × 623 px), downloaded at your request on 19 December 2026.
- [x] **Covers for four more.** One-Punch Man, Solo Leveling, Chainsaw Man and Attack on Titan use their volume 1 covers, taken from the low-resolution copies in their Wikipedia articles (19 December 2026). The publishers' own pages (VIZ, Yen Press, Kodansha USA) couldn't be used because automated access to them was blocked.
- [x] **Boruto: Two Blue Vortex cover**, the volume 1 cover, supplied by you on 19 December 2026. Every title now has a cover.
- [ ] **Sharper covers (optional).** The four covers from Wikipedia are about 250 × 390 px, so they look slightly soft on high-density screens. Replace them with larger official images in the admin whenever you like. The five WEBTOON posters are 480 × 623 px.
- [ ] **Attack on Titan banner (optional).** The prototype's `SKN.png` is a "Nah, I'd win" cat meme, not Attack on Titan art, so it isn't used. The page now shows the volume 1 cover. Upload a wide banner whenever you like.
- [ ] **`vaga.jpg`** (likely *Vagabond* art) and **`image front.png` / `background back.png`** in the legacy folder aren't used, because none matches a catalog title. Delete them, or keep them for reference.

## 3. Facts that need checking

- [ ] **Nano Machine (optional).** Listed as "Ongoing", following the Indonesian WEBTOON page (episode 324, December 2026), because the English page still stops at episode 5 (June 2022). The year 2020 comes from the Webtoon Guide database, a secondary source. If you follow a particular edition, set the status in **Admin → Manga**. Otherwise nothing is needed.
- [ ] **Re-check statuses before launch.** Status and latest-episode facts were checked on 19 December 2026 and will go out of date: Omniscient Reader's Viewpoint (season 2 resumed 24 Nov 2026), The World After the Fall (on hiatus), One-Punch Man (irregular), Boruto: Two Blue Vortex (ongoing), Lookism and Nano Machine (ongoing).
- [ ] **Chainsaw Man ending.** Recorded as completed (chapter 232, 24 March 2026) based on Anime News Network quoting VIZ. VIZ's own page hadn't been updated when checked.
- [ ] **The Swordmaster's Son: art credit.** The artist field is empty because the sources disagree. MyAnimeList says Lee Jewon, Tapas lists AZI, and Piccoma lists "Azi COBY Mr. BIG" without roles. Fill it in **Admin → Manga** once the KakaoPage or Tapas credits page confirms it. Status and start date also come from MyAnimeList.
- [ ] **Solo Leveling: Ragnarok: writer credit.** Recorded as Daul (Tapas), with art by JIN (REDICE STUDIO). Anime News Network's 2024 article names Chugong as the writer. Status and genres come from MyAnimeList. Its art team changes between seasons, so re-check the credit when season 3 starts.

## 4. Text and settings

- [ ] **Synopses.** All twenty titles have a short original synopsis. Rewrite them in your own voice if you like, in **Admin → Manga**.
- [ ] **Terms and privacy.** Written to match how the application works, dated 19 December 2026. They are not legal advice; have them reviewed before a public launch, especially if you start collecting payments or emails.
- [ ] **Contact details and footer note** are taken from the site settings. Check them in **Admin → Site settings**.
- [ ] **Premium.** The page lists planned features with "price not set" and disabled buttons. Prices and a payment provider are your decision, and nothing has been invented. If Premium isn't planned, turn off the promotion band in **Admin → Homepage content** and remove the Premium links.
- [ ] **Logo and favicon.** The site uses the text logo "REED." and a generated "R." favicon. Upload real files in **Admin → Site settings** if you have them.

## 5. Accounts

- [ ] **Create the first Super Admin** with `php artisan reed:create-admin`. No admin account or password ships with the project.
- [ ] **The community starts empty.** No posts were seeded, because fake posts would misrepresent the community.

## 6. Hosting limits that affect content

- [ ] **PHP upload limits** on your host (`upload_max_filesize`, `post_max_size`, `max_file_uploads`) cap how many pages can be uploaded at once. The uploader adapts, but 8M / 64M / 60 or higher suit chapter uploads.
- [ ] **No image resizing.** Neither GD nor Imagick is required, so images are stored exactly as uploaded. Prepare web-sized images (covers about 600 × 900 px, banners about 1600 × 900 px, chapter pages 800–1200 px wide) before uploading.
