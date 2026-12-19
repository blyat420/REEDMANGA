<?php

namespace App\Http\Controllers;

use App\Models\CommunityPost;
use App\Models\Genre;
use App\Models\Manga;
use App\Support\CatalogQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = CatalogQuery::filters($request);
        $manga = CatalogQuery::build($filters)->paginate(config('reed.catalog.per_page'))->withQueryString();

        return view('catalog.index', [
            'manga' => $manga,
            'filters' => $filters,
            'genres' => $this->genreOptions(),
            'activeGenre' => $filters['genre'] ? Genre::where('slug', $filters['genre'])->first() : null,
        ]);
    }

    /**
     * There are no real read counts, so "Popular" is honest about what it shows:
     * the editors' curated order, and titles ranked by actual community posts.
     */
    public function popular(): View
    {
        $picks = HomeController::section('picks');

        $discussed = Manga::published()
            ->withCount(['communityPosts as discussion_count' => fn (Builder $q) => $q->where('status', 'published')])
            ->whereHas('communityPosts', fn (Builder $q) => $q->where('status', 'published'))
            ->with(['genres:id,name,slug', 'latestPublishedChapter'])
            ->orderByDesc('discussion_count')->orderBy('title')
            ->take(6)->get();

        return view('catalog.popular', compact('picks', 'discussed'));
    }

    public function genres(): View
    {
        $genres = Genre::query()
            ->withCount(['manga as published_count' => fn (Builder $q) => $q->published()])
            ->orderBy('name')->get();

        return view('catalog.genres', compact('genres'));
    }

    public function genre(Request $request, string $slug): View|Response
    {
        $genre = Genre::where('slug', $slug)->first();
        if (! $genre) {
            return response()->view('catalog.genre-missing', ['slug' => mb_substr($slug, 0, 80), 'genres' => $this->genreOptions()], 404);
        }

        $filters = CatalogQuery::filters($request);
        $filters['genre'] = $genre->slug;
        $manga = CatalogQuery::build($filters)->paginate(config('reed.catalog.per_page'))->withQueryString();

        return view('catalog.genre', compact('genre', 'manga', 'filters'));
    }

    private function genreOptions()
    {
        return Genre::query()
            ->withCount(['manga as published_count' => fn (Builder $q) => $q->published()])
            ->whereHas('manga', fn (Builder $q) => $q->published())->orderBy('name')->get();
    }
}
