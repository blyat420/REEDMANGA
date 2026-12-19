<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\HomeItem;
use App\Models\Manga;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports database/seeders/data/catalog.php. Safe to run more than once:
 * existing records (matched by slug) are left untouched, so edits made in the
 * admin are never overwritten.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__.'/data/catalog.php';

        DB::transaction(function () use ($data) {
            $genreIds = [];
            foreach ($data['genres'] as $name => $description) {
                $genre = Genre::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'description' => $description]);
                $genreIds[$name] = $genre->id;
            }

            foreach ($data['manga'] as $row) {
                if (Manga::withTrashed()->where('slug', $row['slug'])->exists()) {
                    continue;
                }

                $manga = new Manga(collect($row)->only([
                    'title', 'slug', 'alternative_titles', 'synopsis', 'author', 'artist', 'format', 'release_year',
                    'publication_status', 'metadata_source', 'metadata_verification_status', 'metadata_notes',
                ])->all());
                $manga->status = $row['status'];
                $manga->published_at = $row['status'] === 'published' ? now() : null;
                $manga->save();

                $manga->genres()->sync(array_map(fn ($g) => $genreIds[$g], $row['genres']));

                foreach (['cover' => 'cover_image', 'banner' => 'banner_image'] as $key => $column) {
                    $source = ($row[$key] ?? null) ? __DIR__.'/assets/manga/'.$row[$key] : null;
                    if ($source && is_file($source)) {
                        $path = Storage::disk('public')->putFileAs('manga/'.$manga->id.'/'.$key, new File($source), Str::uuid().'.'.strtolower(pathinfo($source, PATHINFO_EXTENSION)));
                        $manga->forceFill([$column => $path])->saveQuietly();
                    }
                }
            }

            foreach ($data['home'] as $section => $entries) {
                foreach (array_values($entries) as $i => $entry) {
                    $manga = Manga::where('slug', $entry['slug'])->first();
                    if ($manga) {
                        HomeItem::firstOrCreate(
                            ['section' => $section, 'manga_id' => $manga->id],
                            ['position' => $i + 1, 'is_active' => true, 'blurb' => $entry['blurb']],
                        );
                    }
                }
            }
        });
    }
}
