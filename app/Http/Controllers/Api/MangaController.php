<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MangaResource;
use App\Models\Manga;
use App\Support\CatalogQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MangaController extends Controller
{
    /**
     * GET /api/v1/manga?q=&genre=&status=&sort=&page=&per_page=&slugs=a,b,c
     * "slugs" returns just those titles (used by the bookmarks and reading-history widgets).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = CatalogQuery::filters($request);
        $query = CatalogQuery::build($filters);

        if ($request->filled('slugs')) {
            $slugs = collect(explode(',', (string) $request->query('slugs')))
                ->map(fn ($s) => trim($s))
                ->filter(fn ($s) => preg_match('/^[a-z0-9-]{1,220}$/', $s))
                ->unique()->take(100)->values();
            $query->whereIn('slug', $slugs->all());
        }

        $perPage = max(1, min((int) $request->query('per_page', config('reed.catalog.per_page')), config('reed.catalog.api_max_per_page')));

        return MangaResource::collection($query->paginate($perPage)->withQueryString())
            ->additional(['filters' => $filters, 'sorts' => CatalogQuery::SORTS]);
    }

    public function show(string $slug): MangaResource|JsonResponse
    {
        $manga = Manga::published()->where('slug', $slug)
            ->with(['genres:id,name,slug', 'latestPublishedChapter', 'publishedChapters'])
            ->first();

        return $manga ? new MangaResource($manga) : response()->json(['message' => 'Manga not found.'], 404);
    }
}
