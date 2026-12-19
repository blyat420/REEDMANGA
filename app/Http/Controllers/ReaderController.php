<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Manga;
use Illuminate\Http\Response;

class ReaderController extends Controller
{
    public function show(string $slug, string $number): Response
    {
        $manga = Manga::published()->where('slug', $slug)->first();
        if (! $manga) {
            return response()->view('errors.manga-missing', ['slug' => mb_substr($slug, 0, 120)], 404);
        }

        $chapters = $manga->publishedChapters()->get(['id', 'manga_id', 'number', 'title', 'page_count', 'status', 'published_at']);
        $chapter = $chapters->first(fn (Chapter $c) => (float) $c->number === (float) $number);

        if (! $chapter) {
            return response()->view('reader.missing', compact('manga', 'chapters', 'number'), 404);
        }

        $chapter->load('pages');
        $index = $chapters->search(fn (Chapter $c) => $c->id === $chapter->id);
        $prev = $index > 0 ? $chapters[$index - 1] : null;
        $next = $chapters[$index + 1] ?? null;

        return response()->view('reader.show', compact('manga', 'chapter', 'chapters', 'prev', 'next'));
    }
}
