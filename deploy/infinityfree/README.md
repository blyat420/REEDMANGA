# Deploying REED to InfinityFree

InfinityFree gives no SSH access, no Composer and no symbolic links, so the app is built on your computer, uploaded by FTP and installed from the browser. The tools in this folder do each step:

| File | What it does |
|---|---|
| `build.php` | Makes an upload-ready copy in `<folder>/htdocs`: the app with production packages in `vendor/`, a root `.htaccess` that serves everything from `public/`, an uploads folder at `public/storage`, and a one-time installer with a random name. It never includes `.env`, the local database, local uploads, tests or docs. |
| `upload.py` | Uploads that copy over FTPS. With `--bundle` (recommended) it packs the app into a few zip parts under InfinityFree's 10 MB file limit and uploads only those plus three small files, which takes minutes instead of hours. It resumes after interruptions and reconnects when InfinityFree drops the session. |
| `install.php` | The installer. It first unpacks the zip parts if there are any (in short steps the browser chains by itself), then checks the hosting, asks for the database and the first Super Admin, creates the tables, loads the catalog (20 titles with covers), writes `.env` and deletes itself. |

## Steps

1. **Create a hosting account** in the InfinityFree client area and pick a domain or free subdomain.
2. **Create a MySQL database** in the control panel (MySQL Databases). Note the MySQL host name (for example `sql123.infinityfree.com`), the database name (`if0_12345678_reed`) and the MySQL user name (`if0_12345678`). The MySQL password is the hosting account password.
3. **Choose PHP 8.3 or newer** for the account if the control panel offers a choice.
4. **Build**, from the project folder:

   ```
   php deploy/infinityfree/build.php C:\path\to\reed-build
   ```

   It prints the installer's address, `/install-<random>.php`, and saves it in `reed-build/INSTALLER.txt`.
5. **Upload:**

   ```
   python deploy/infinityfree/upload.py C:\path\to\reed-build --user if0_12345678 --bundle
   ```

   The script asks for the password (or reads `REED_FTP_PASSWORD`) and never saves it. If it stops, run the same command again to continue. Without `--bundle`, or with FileZilla, every one of the ~6,800 files is sent separately, which takes about 2.5 seconds each on InfinityFree.
6. **Install:** open `https://<your-domain>/install-<random>.php` in your browser. It shows "Unpacking the files" for about a minute, then the form. Fill it in and press Install REED. The installer deletes itself when it finishes.
7. **Sign in** at `https://<your-domain>/admin/login`.

## Notes

- **HTTPS:** request the free SSL certificate in the InfinityFree client area. Install over https if the certificate is ready; the installer sets secure sign-in cookies only when the site address starts with `https://`.
- **Automated clients:** InfinityFree serves a JavaScript check to anything that isn't a browser, so the public API at `/api/v1` works from browsers on the same site but not from scripts or other servers.
- **Email:** InfinityFree blocks outgoing mail, and REED sends none.
- **Updating later:** build again, upload only the changed files, and do not upload a new installer if `.env` already exists on the server (the installer refuses to run then anyway). New migrations need a one-time script that runs `migrate --force`; never `migrate:fresh` on a live database.
- **Adding catalog titles to a live site:** upload the new `database/seeders/data/catalog.php` and its images in `database/seeders/assets/manga/`. Copy `add-catalog-titles.php` to `htdocs/public/` under a random name, open it once in a browser, then read its report. It runs only `CatalogSeeder`, which skips every title already in the database, so it doesn't touch edited or deleted titles. It logs each added title in the activity log and then deletes itself. Used on 20 December 2026 to add ten titles to the live site.
- **InfinityFree re-encodes uploaded images:** JPEG and PNG files uploaded over FTP are re-saved by the server's GD library (JPEG quality 90), so their size changes while their dimensions stay the same. Check an uploaded image by decoding it and comparing its dimensions, not by its size. Other files arrive byte for byte.
- **What the installer writes:** `.env` holds `APP_KEY`, the database password, `DB_ENGINE=InnoDB` (InfinityFree's MySQL defaults to MyISAM, which rejects Laravel's indexes) and `PUBLIC_STORAGE_ROOT=public/storage` (uploads are stored inside `public/` because the host cannot make the `storage` link).
- **Rehearsed** on 19 December 2026 with XAMPP Apache (PHP 8.3) and a MariaDB 10.11 server set to default to MyISAM: the installer, every public page, admin sign-in, a cover upload, and the security checks below all passed. Unpacking the bundle was tested with both ZipArchive (PHP 8.6) and PharData (PHP 8.3, no zip extension): all 6,767 files matched the build byte for byte.

## What stays private

The root `.htaccess` sends every request into `public/`, so `/.env`, `/vendor/...`, `/composer.json` and `/storage/logs/...` answer 404. Dot-files such as `.htaccess` answer 403. Inside `public/storage`, only images are served: scripts, HTML, SVG and JavaScript answer 403 and never run.
