<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\HomeItem;
use App\Models\Manga;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $hero = self::section('hero');
        $picks = SiteSetting::bool('home_show_picks') ? self::section('picks') : collect();

        // With no editorial hero configured, fall back to the most recently added titles that have artwork.
        if ($hero->isEmpty()) {
            $hero = Manga::published()->whereNotNull('banner_image')->with('genres:id,name,slug', 'latestPublishedChapter')
                ->latest('published_at')->take(4)->get()
                ->map(fn (Manga $m) => (object) ['manga' => $m, 'blurb' => null]);
        }

        $recent = SiteSetting::bool('home_show_recent')
            ? Manga::published()->with(['genres:id,name,slug', 'latestPublishedChapter'])->latest('published_at')->take(8)->get()
            : collect();

        $genres = SiteSetting::bool('home_show_genres')
            ? Genre::query()->withCount(['manga as published_count' => fn (Builder $q) => $q->published()])
                ->whereHas('manga', fn (Builder $q) => $q->published())->orderBy('name')->get()
            : collect();

        $spotlight = null;
        if ($slug = SiteSetting::get('home_genre_spotlight')) {
            $genre = Genre::where('slug', $slug)->first();
            if ($genre) {
                $items = $genre->manga()->published()->with(['genres:id,name,slug', 'latestPublishedChapter'])->orderBy('title')->take(6)->get();
                $spotlight = $items->isNotEmpty() ? (object) ['genre' => $genre, 'items' => $items] : null;
            }
        }

        return view('home', compact('hero', 'picks', 'recent', 'genres', 'spotlight'));
    }

    /** Active editorial items of one homepage section whose manga is publicly visible. */
    public static function section(string $section): Collection
    {
        return HomeItem::query()
            ->where('section', $section)->where('is_active', true)
            ->whereHas('manga', fn (Builder $q) => $q->published())
            ->with(['manga' => fn ($q) => $q->with(['genres:id,name,slug', 'latestPublishedChapter'])])
            ->orderBy('position')->orderBy('id')
            ->get();
    }
}
