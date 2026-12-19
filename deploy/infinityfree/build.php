<?php
// Builds an InfinityFree-ready copy of REED: <output>/htdocs holds the whole app with vendor/ (no dev
// packages), a root .htaccess that serves everything from public/, uploads stored in public/storage
// (InfinityFree cannot make symbolic links) and a one-time installer at public/install-<random>.php.
// Usage, from the project folder:  php deploy/infinityfree/build.php <output-folder>
// Needs git and Composer in PATH. Ships what git tracks (plus new files not ignored), never .env,
// the local database, local uploads, tests or docs.

$root = dirname(__DIR__, 2);
$out = $argv[1] ?? null;
if (! $out) {
    fwrite(STDERR, "usage: php deploy/infinityfree/build.php <output-folder>\n");
    exit(1);
}
if (file_exists($out)) {
    fwrite(STDERR, "$out already exists; choose a new folder\n");
    exit(1);
}
$htdocs = rtrim(str_replace('\\', '/', $out), '/').'/htdocs';

exec('git -C '.escapeshellarg($root).' ls-files -z --cached --others --exclude-standard', $lines, $code);
if ($code !== 0) {
    fwrite(STDERR, "git ls-files failed\n");
    exit(1);
}
$files = array_filter(explode("\0", implode("\n", $lines)), 'strlen');

// not needed on the server
$skip = '#^(tests/|legacy/|deploy/|[^/]+\.md$|phpunit\.xml$|\.editorconfig$|\.gitattributes$|\.gitignore$|\.env\.example$)#';
$count = 0;
foreach ($files as $rel) {
    $rel = str_replace('\\', '/', $rel);
    if (preg_match($skip, $rel) || ! is_file("$root/$rel")) {
        continue;
    }
    @mkdir(dirname("$htdocs/$rel"), 0755, true);
    copy("$root/$rel", "$htdocs/$rel");
    $count++;
}
// empty but writable folders Laravel expects
foreach (['storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions',
    'storage/framework/views', 'storage/logs', 'bootstrap/cache', 'public/storage'] as $dir) {
    @mkdir("$htdocs/$dir", 0755, true);
}

passthru('composer install --no-dev --optimize-autoloader --no-interaction --no-progress --working-dir='.escapeshellarg($htdocs), $code);
if ($code !== 0) {
    fwrite(STDERR, "composer install failed\n");
    exit(1);
}
@unlink("$htdocs/bootstrap/cache/packages.php"); // rebuilt on the server on the first request
@unlink("$htdocs/bootstrap/cache/services.php");

// Every request is served from public/, so .env, vendor/ and storage/ are never reachable directly.
file_put_contents("$htdocs/.htaccess", <<<'HT'
# REED on InfinityFree: the whole app sits in htdocs and every request is served from public/,
# so .env, vendor/ and storage/ can never be opened from the web.
Options -Indexes
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>

HT);

// Inside public/ Laravel's trailing-slash rule reads REQUEST_URI, which now starts with /public;
// build the redirect from the path inside public/ instead.
$ht = "$htdocs/public/.htaccess";
$text = str_replace("\r\n", "\n", file_get_contents($ht)); // the working copy may have Windows line endings
$old = "    RewriteCond %{REQUEST_FILENAME} !-d\n    RewriteCond %{REQUEST_URI} (.+)/$\n    RewriteRule ^ %1 [L,R=301]\n";
$new = "    RewriteCond %{REQUEST_FILENAME} !-d\n    RewriteRule ^(.+)/$ /$1 [L,R=301]\n";
if (substr_count($text, $old) !== 1) {
    fwrite(STDERR, "public/.htaccess: trailing-slash rule not found\n");
    exit(1);
}
file_put_contents($ht, str_replace($old, $new, $text));

// Uploaded images only: never run or render anything else from public/storage.
// (InfinityFree answers 500 to Require/FilesMatch in a sub-folder .htaccess, so mod_rewrite only.)
file_put_contents("$htdocs/public/storage/.htaccess", <<<'HT'
Options -Indexes
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule (^|/)\. - [F]
    RewriteRule \.(php[0-9]?|phtml|phar|pht|shtml|cgi|pl|py|html?|svg|js)$ - [F,NC]
</IfModule>

HT);

$installer = 'install-'.bin2hex(random_bytes(12)).'.php';
copy(__DIR__.'/install.php', "$htdocs/public/$installer");

$total = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($htdocs, FilesystemIterator::SKIP_DOTS)) as $f) {
    $total++;
}
echo "\nBuilt $htdocs\n  $count project files, $total files in all (with vendor/)\n  installer: /$installer\n";
file_put_contents(dirname($htdocs).'/INSTALLER.txt', "Open https://<your-domain>/$installer after the upload.\n");
