<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Keeps links to the old static prototype (index.html, manga-detail.html?id=orv, ...) working.
 */
class LegacyRedirectController extends Controller
{
    /** Old prototype ids -> current slugs (see CONTENT_GAPS.md for how the four renamed ids were identified). */
    private const MANGA = [
        'orv' => 'omniscient-readers-viewpoint',
        'watf' => 'the-world-after-the-fall',
        'tged' => 'the-greatest-estate-developer',
        'lksm' => 'lookism',
        'nm' => 'nano-machine',
        'opm' => 'one-punch-man',
        'sl' => 'solo-leveling',
        'boruto' => 'boruto-two-blue-vortex',
        'csm' => 'chainsaw-man',
        'skn' => 'attack-on-titan', // prototype "SKN / Shokunin", identified by the owner as Shingeki no Kyojin
    ];

    public function __invoke(Request $request, string $page): RedirectResponse
    {
        $slug = self::MANGA[strtolower((string) $request->query('id'))] ?? null;

        $target = match ($page) {
            'index' => route('home'),
            'manga-list' => $request->filled('q') ? route('catalog', ['q' => mb_substr((string) $request->query('q'), 0, 100)]) : route('catalog'),
            'popular' => route('popular'),
            'genre' => $this->genreUrl((string) $request->query('g')),
            'manga-detail' => $slug ? route('manga.show', $slug) : route('catalog'),
            'reader' => $slug && preg_match('/^\d{1,6}$/', (string) $request->query('ch'))
                ? route('reader', [$slug, $request->query('ch')])
                : ($slug ? route('manga.show', $slug) : route('catalog')),
            'login' => route('login'),
            'profile' => route('profile'),
            'bookmark' => route('bookmarks'),
            'premium' => route('premium'),
            'community' => route('community'),
            default => route('home'),
        };

        return redirect()->to($target, 301);
    }

    private function genreUrl(string $name): string
    {
        $genre = $name !== '' ? Genre::where('slug', strtolower($name))->orWhere('name', $name)->first() : null;

        return $genre ? route('genres.show', $genre->slug) : route('genres.index');
    }
}
