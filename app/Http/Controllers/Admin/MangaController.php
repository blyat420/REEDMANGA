<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MangaRequest;
use App\Models\ActivityLog;
use App\Models\Genre;
use App\Models\Manga;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MangaController extends Controller
{
    private const SORTS = [
        'updated' => 'Recently updated',
        'created' => 'Recently created',
        'title' => 'Title A–Z',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Manga::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(Manga::STATUSES))],
            'publication_status' => ['nullable', Rule::in(array_keys(Manga::PUBLICATION_STATUSES))],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);

        $manga = Manga::query()
            ->search($filters['q'] ?? null)
            ->when($filters['genre'] ?? null, fn ($q, $g) => $q->whereHas('genres', fn ($w) => $w->where('genres.id', $g)))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['publication_status'] ?? null, fn ($q, $s) => $q->where('publication_status', $s))
            ->with('genres:id,name')
            ->withCount('chapters')
            ->withMax('chapters', 'number')
            ->when(($filters['sort'] ?? 'updated'), fn ($q, $sort) => match ($sort) {
                'title' => $q->orderBy('title'),
                'created' => $q->latest('created_at'),
                default => $q->latest('updated_at'),
            })
            ->paginate(15)->withQueryString();

        return view('admin.manga.index', [
            'manga' => $manga,
            'filters' => $filters,
            'genres' => Genre::orderBy('name')->get(['id', 'name']),
            'sorts' => self::SORTS,
            'trashCount' => Manga::onlyTrashed()->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Manga::class);

        return view('admin.manga.form', ['manga' => new Manga(['status' => 'draft', 'publication_status' => 'unknown', 'metadata_verification_status' => 'unverified']), 'genres' => Genre::orderBy('name')->get()]);
    }

    public function store(MangaRequest $request): RedirectResponse
    {
        $manga = new Manga;
        $this->persist($manga, $request);
        ActivityLog::record('manga.created', 'Created manga "'.$manga->title.'"', $manga, ['status' => $manga->status]);

        return redirect()->route('admin.manga.show', $manga)->with('status', 'Manga created.');
    }

    public function show(Manga $manga): View
    {
        Gate::authorize('view', $manga);
        $manga->load(['genres', 'creator:id,name', 'updater:id,name'])->loadCount('chapters');
        $chapters = $manga->chapters()->latest('number')->take(8)->get();

        return view('admin.manga.show', compact('manga', 'chapters'));
    }

    public function edit(Manga $manga): View
    {
        Gate::authorize('update', $manga);
        $manga->load('genres:id');

        return view('admin.manga.form', ['manga' => $manga, 'genres' => Genre::orderBy('name')->get()]);
    }

    public function update(MangaRequest $request, Manga $manga): RedirectResponse
    {
        $wasStatus = $manga->status;
        $this->persist($manga, $request);

        ActivityLog::record(
            $wasStatus !== $manga->status ? 'manga.'.($manga->status === 'published' ? 'published' : 'unpublished') : 'manga.updated',
            'Updated manga "'.$manga->title.'"',
            $manga,
            ['status' => $manga->status],
        );

        return redirect()->route('admin.manga.show', $manga)->with('status', 'Changes saved.');
    }

    /** Moves the manga to the trash (soft delete). Files are kept so it can be restored. */
    public function destroy(Manga $manga): RedirectResponse
    {
        Gate::authorize('delete', $manga);
        $manga->delete();
        ActivityLog::record('manga.trashed', 'Moved manga "'.$manga->title.'" to the trash', $manga);

        return redirect()->route('admin.manga.index')->with('status', '"'.$manga->title.'" moved to the trash. It is hidden from the public site and can be restored.');
    }

    public function trash(): View
    {
        Gate::authorize('viewAny', Manga::class);
        $manga = Manga::onlyTrashed()->withCount('chapters')->latest('deleted_at')->paginate(15);

        return view('admin.manga.trash', compact('manga'));
    }

    public function restore(int $id): RedirectResponse
    {
        $manga = Manga::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $manga);
        $manga->restore();
        ActivityLog::record('manga.restored', 'Restored manga "'.$manga->title.'"', $manga);

        return redirect()->route('admin.manga.show', $manga)->with('status', 'Manga restored.');
    }

    /** Permanent delete: removes chapters, pages, homepage entries and every stored image of this manga. */
    public function forceDelete(Request $request, int $id): RedirectResponse
    {
        $manga = Manga::onlyTrashed()->findOrFail($id);
        Gate::authorize('forceDelete', $manga);

        $request->validate(['confirm_title' => ['required', 'string']]);
        if (trim($request->input('confirm_title')) !== $manga->title) {
            return back()->withErrors(['confirm_title' => 'Type the exact title to confirm the permanent delete.']);
        }

        $title = $manga->title;
        DB::transaction(fn () => $manga->forceDelete()); // FK cascades remove chapters, pages, pivot rows and home items.
        ImageStore::deleteDirectory('manga/'.$id);
        ActivityLog::record('manga.deleted', 'Permanently deleted manga "'.$title.'"', null, ['manga_id' => $id]);

        return redirect()->route('admin.manga.trash')->with('status', '"'.$title.'" was permanently deleted.');
    }

    /**
     * Saves fields, genres and images in one transaction. Newly stored files are removed again
     * if anything fails; replaced files are only deleted after the database commit succeeded.
     */
    private function persist(Manga $manga, MangaRequest $request): void
    {
        $data = $request->validated();
        $newFiles = [];
        $obsolete = [];

        try {
            DB::transaction(function () use ($manga, $request, $data, &$newFiles, &$obsolete) {
                $manga->fill([
                    'title' => trim($data['title']),
                    'slug' => $data['slug'],
                    'alternative_titles' => $data['alternative_titles'] ?: null,
                    'synopsis' => $data['synopsis'] ?? null,
                    'author' => $data['author'] ?? null,
                    'artist' => $data['artist'] ?? null,
                    'format' => $data['format'] ?? null,
                    'release_year' => $data['release_year'] ?? null,
                    'status' => $data['status'],
                    'publication_status' => $data['publication_status'],
                    'metadata_source' => $data['metadata_source'] ?? null,
                    'metadata_verification_status' => $data['metadata_verification_status'],
                    'metadata_notes' => $data['metadata_notes'] ?? null,
                ]);

                if ($manga->status === 'published' && ! $manga->published_at) {
                    $manga->published_at = now();
                }
                if (! $manga->exists) {
                    $manga->created_by = $request->user()->id;
                }
                $manga->updated_by = $request->user()->id;
                $manga->save();

                $manga->genres()->sync($data['genres'] ?? []);

                foreach (['cover' => 'cover_image', 'banner' => 'banner_image'] as $field => $column) {
                    if ($request->hasFile($field)) {
                        $stored = ImageStore::store($request->file($field), 'manga/'.$manga->id.'/'.$field);
                        $newFiles[] = $stored['path'];
                        if ($manga->$column) {
                            $obsolete[] = $manga->$column;
                        }
                        $manga->$column = $stored['path'];
                    } elseif ($request->boolean('remove_'.$field) && $manga->$column) {
                        $obsolete[] = $manga->$column;
                        $manga->$column = null;
                    }
                }
                $manga->saveQuietly();
            });
        } catch (\Throwable $e) {
            array_map([ImageStore::class, 'delete'], $newFiles);
            throw $e;
        }

        array_map([ImageStore::class, 'delete'], $obsolete);
    }
}
