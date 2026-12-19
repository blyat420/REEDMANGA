<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GenreRequest;
use App\Models\ActivityLog;
use App\Models\Genre;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GenreController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 60));
        $genres = Genre::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => Like::orWhere(Like::where($x, 'name', $q), 'slug', $q)))
            ->withCount(['manga', 'manga as published_count' => fn ($m) => $m->published()])
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.genres.index', compact('genres', 'q'));
    }

    public function create(): View
    {
        return view('admin.genres.form', ['genre' => new Genre]);
    }

    public function store(GenreRequest $request): RedirectResponse
    {
        $genre = Genre::create($request->validated());
        ActivityLog::record('genre.created', 'Created genre "'.$genre->name.'"', $genre);

        return redirect()->route('admin.genres.index')->with('status', 'Genre "'.$genre->name.'" created.');
    }

    public function show(Genre $genre): View
    {
        $manga = $genre->manga()->withTrashed()->orderBy('title')->get(['manga.id', 'title', 'status', 'deleted_at']);

        return view('admin.genres.show', compact('genre', 'manga'));
    }

    public function edit(Genre $genre): View
    {
        return view('admin.genres.form', compact('genre'));
    }

    public function update(GenreRequest $request, Genre $genre): RedirectResponse
    {
        $genre->update($request->validated());
        ActivityLog::record('genre.updated', 'Updated genre "'.$genre->name.'"', $genre);

        return redirect()->route('admin.genres.index')->with('status', 'Genre saved.');
    }

    /** A genre still attached to manga is only deleted after an explicit confirmation. */
    public function destroy(Request $request, Genre $genre): RedirectResponse
    {
        $count = $genre->manga()->withTrashed()->count();
        if ($count > 0 && ! $request->boolean('confirm_detach')) {
            return back()->withErrors(['genre' => '"'.$genre->name.'" is used by '.$count.' manga. Tick the confirmation box to remove it from them and delete it.']);
        }

        $name = $genre->name;
        $genre->delete(); // pivot rows cascade
        ActivityLog::record('genre.deleted', 'Deleted genre "'.$name.'"'.($count ? ' (removed from '.$count.' manga)' : ''), null, ['genre' => $name]);

        return redirect()->route('admin.genres.index')->with('status', 'Genre "'.$name.'" deleted.');
    }
}
