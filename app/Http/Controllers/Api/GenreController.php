<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GenreResource;
use App\Http\Resources\MangaResource;
use App\Models\Genre;
use App\Support\CatalogQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GenreController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $genres = Genre::query()
            ->withCount(['manga as published_count' => fn (Builder $q) => $q->published()])
            ->orderBy('name')->get();

        return GenreResource::collection($genres);
    }

    public function manga(Request $request, string $slug): AnonymousResourceCollection|JsonResponse
    {
        $genre = Genre::where('slug', $slug)->first();
        if (! $genre) {
            return response()->json(['message' => 'Genre not found.'], 404);
        }

        $filters = CatalogQuery::filters($request);
        $filters['genre'] = $genre->slug;
        $perPage = max(1, min((int) $request->query('per_page', config('reed.catalog.per_page')), config('reed.catalog.api_max_per_page')));

        return MangaResource::collection(CatalogQuery::build($filters)->paginate($perPage)->withQueryString())
            ->additional(['genre' => new GenreResource($genre)]);
    }
}
