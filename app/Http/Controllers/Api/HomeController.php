<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HomeController as WebHome;
use App\Http\Resources\GenreResource;
use App\Http\Resources\MangaResource;
use App\Models\Genre;
use App\Models\HomeItem;
use App\Models\Manga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    /** Editorial homepage selections (managed in the admin) plus automatic "recently added". */
    public function __invoke(): JsonResponse
    {
        $editorial = fn (string $section) => WebHome::section($section)->map(fn (HomeItem $item) => [
            'blurb' => $item->blurb,
            'manga' => new MangaResource($item->manga),
        ])->values();

        return response()->json([
            'hero' => $editorial('hero'),
            'editors_picks' => $editorial('picks'),
            'recently_added' => MangaResource::collection(
                Manga::published()->with(['genres:id,name,slug', 'latestPublishedChapter'])->latest('published_at')->take(8)->get()
            ),
            'genres' => GenreResource::collection(
                Genre::query()->withCount(['manga as published_count' => fn (Builder $q) => $q->published()])
                    ->whereHas('manga', fn (Builder $q) => $q->published())->orderBy('name')->get()
            ),
            'note' => 'Hero and editors_picks are editorial selections, not rankings by reader activity.',
        ]);
    }
}
