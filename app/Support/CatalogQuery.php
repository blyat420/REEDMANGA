<?php

namespace App\Support;

use App\Models\Manga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * One implementation of catalog search / filter / sort, shared by the public
 * catalog pages and /api/v1/manga so both always return the same results.
 */
class CatalogQuery
{
    public const SORTS = [
        'title' => 'Title A–Z',
        'title_desc' => 'Title Z–A',
        'recent' => 'Recently added',
        'year_desc' => 'Release year, newest',
        'year_asc' => 'Release year, oldest',
    ];

    /** Normalised, validated filters from a request (invalid values fall back to defaults). */
    public static function filters(Request $request): array
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $genre = (string) $request->query('genre', '');
        $status = (string) $request->query('status', '');
        $sort = (string) $request->query('sort', 'title');

        return [
            'q' => $q,
            'genre' => preg_match('/^[a-z0-9-]{1,80}$/', $genre) ? $genre : '',
            'status' => array_key_exists($status, Manga::PUBLICATION_STATUSES) ? $status : '',
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'title',
        ];
    }

    public static function build(array $filters): Builder
    {
        $query = Manga::query()->published()
            ->with(['genres:id,name,slug', 'latestPublishedChapter'])
            ->search($filters['q'] ?? '');

        if (! empty($filters['genre'])) {
            $query->whereHas('genres', fn (Builder $g) => $g->where('slug', $filters['genre']));
        }

        if (! empty($filters['status'])) {
            $query->where('publication_status', $filters['status']);
        }

        return match ($filters['sort'] ?? 'title') {
            'title_desc' => $query->orderByDesc('title'),
            'recent' => $query->orderByDesc('published_at')->orderBy('title'),
            'year_desc' => $query->orderByRaw('release_year IS NULL')->orderByDesc('release_year')->orderBy('title'),
            'year_asc' => $query->orderByRaw('release_year IS NULL')->orderBy('release_year')->orderBy('title'),
            default => $query->orderBy('title'),
        };
    }
}
