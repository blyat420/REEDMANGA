<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChapterResource;
use App\Models\Chapter;
use App\Models\Manga;
use Illuminate\Http\JsonResponse;

class ChapterController extends Controller
{
    public function index(string $slug): JsonResponse
    {
        $manga = Manga::published()->where('slug', $slug)->first();
        if (! $manga) {
            return response()->json(['message' => 'Manga not found.'], 404);
        }

        return response()->json([
            'manga' => ['slug' => $manga->slug, 'title' => $manga->title],
            'data' => ChapterResource::collection($manga->publishedChapters()->get()),
        ]);
    }

    public function show(string $slug, string $number): JsonResponse
    {
        $manga = Manga::published()->where('slug', $slug)->first();
        if (! $manga) {
            return response()->json(['message' => 'Manga not found.'], 404);
        }

        $chapters = $manga->publishedChapters()->get();
        $index = $chapters->search(fn (Chapter $c) => (float) $c->number === (float) $number);
        if ($index === false) {
            return response()->json(['message' => 'Chapter not found or not published.'], 404);
        }

        $chapter = $chapters[$index]->load('pages');
        $nav = fn (?Chapter $c) => $c ? ['number' => $c->displayNumber(), 'label' => $c->label(), 'url' => route('reader', [$manga->slug, $c->displayNumber()])] : null;

        return response()->json([
            'manga' => ['slug' => $manga->slug, 'title' => $manga->title, 'url' => route('manga.show', $manga->slug)],
            'data' => new ChapterResource($chapter),
            'navigation' => [
                'previous' => $nav($index > 0 ? $chapters[$index - 1] : null),
                'next' => $nav($chapters[$index + 1] ?? null),
            ],
        ]);
    }
}
