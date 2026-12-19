<?php
// One-time script for a live REED site without SSH (such as InfinityFree): adds the titles in
// database/seeders/data/catalog.php that the live database does not have yet, with their covers.
// It runs only CatalogSeeder, which skips every slug that already exists (even soft-deleted ones),
// so titles edited in the admin are never touched and nothing is deleted.
//
// Use: upload the new catalog.php and its images in database/seeders/assets/manga/, copy this file to
// public/<something random>.php, open it once in a browser, then check the result. It deletes itself.

declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$root = dirname(__DIR__);
if (! is_file($root.'/.env')) {
    http_response_code(409);
    exit("REED is not installed here yet. Run the installer instead.\n");
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$before = App\Models\Manga::withTrashed()->pluck('id')->all();
$genresBefore = App\Models\Genre::count();

try {
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\CatalogSeeder', '--force' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Adding titles failed, so the database was left as it was (the seeder runs in one transaction): ', get_class($e), ': ', mb_substr($e->getMessage(), 0, 300), "\n";
    echo @unlink(__FILE__) ? "This script has deleted itself; upload it again after fixing the problem.\n" : "Delete this file from htdocs/public now.\n";
    exit;
}

$added = App\Models\Manga::whereNotIn('id', $before)->orderBy('id')->get();
foreach ($added as $manga) {
    App\Models\ActivityLog::record('manga.created', "Added \"{$manga->title}\" from the catalog file", $manga, ['source' => 'CatalogSeeder']);
}

echo 'Added ', $added->count(), ' title(s) and ', App\Models\Genre::count() - $genresBefore, " genre(s).\n";
foreach ($added as $manga) {
    echo '- ', $manga->title, ' (', $manga->slug, ', ', $manga->status, ')', $manga->cover_image ? ', with cover' : ', NO COVER', $manga->banner_image ? ' and banner' : '', "\n";
}
echo 'Published titles now: ', App\Models\Manga::where('status', 'published')->count(), "\n";
echo @unlink(__FILE__) ? "This script has deleted itself.\n" : "Delete this file from htdocs/public now.\n";
