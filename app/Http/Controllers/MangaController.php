<?php

namespace App\Http\Controllers;

use App\Models\Manga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

class MangaController extends Controller
{
    public function show(string $slug): Response
    {
        $manga = Manga::published()->where('slug', $slug)
            ->with(['genres:id,name,slug', 'publishedChapters'])
            ->first();

        if (! $manga) {
            return response()->view('errors.manga-missing', ['slug' => mb_substr($slug, 0, 120)], 404);
        }

        $chapters = $manga->publishedChapters->sortByDesc('number')->values();
        $genreIds = $manga->genres->pluck('id');

        // Related = other published titles sharing the most genres.
        $related = $genreIds->isEmpty() ? collect() : Manga::published()
            ->whereKeyNot($manga->id)
            ->whereHas('genres', fn (Builder $q) => $q->whereIn('genres.id', $genreIds))
            ->withCount(['genres as shared_genres' => fn (Builder $q) => $q->whereIn('genres.id', $genreIds)])
            ->with(['genres:id,name,slug', 'latestPublishedChapter'])
            ->orderByDesc('shared_genres')->orderBy('title')
            ->take(4)->get();

        return response()->view('manga.show', compact('manga', 'chapters', 'related'));
    }
}
