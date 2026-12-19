<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChapterRequest;
use App\Models\ActivityLog;
use App\Models\Chapter;
use App\Models\Manga;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChapterController extends Controller
{
    /** Chapter Management landing page: pick a manga first. */
    public function overview(Request $request): View
    {
        $q = mb_substr((string) $request->query('q', ''), 0, 100);
        $manga = Manga::query()->search($q)
            ->withCount(['chapters', 'chapters as published_chapters_count' => fn ($c) => $c->where('status', 'published')])
            ->withMax('chapters', 'number')
            ->orderBy('title')->paginate(20)->withQueryString();

        return view('admin.chapters.overview', compact('manga', 'q'));
    }

    public function index(Manga $manga): View
    {
        $chapters = $manga->chapters()->withCount('pages')->orderByDesc('number')->paginate(25);

        return view('admin.chapters.index', compact('manga', 'chapters'));
    }

    public function create(Manga $manga): View
    {
        $next = (float) ($manga->chapters()->max('number') ?? 0) + 1;
        $chapter = new Chapter(['number' => Chapter::formatNumber(floor($next)), 'status' => 'draft']);

        return view('admin.chapters.form', compact('manga', 'chapter'));
    }

    public function store(ChapterRequest $request, Manga $manga): RedirectResponse
    {
        $chapter = new Chapter($request->safe()->only(['number', 'title', 'synopsis', 'release_date']));
        $chapter->status = 'draft'; // a new chapter has no pages yet, so it always starts as a draft
        $chapter->manga()->associate($manga);
        $chapter->save();

        ActivityLog::record('chapter.created', 'Created '.$chapter->label().' of "'.$manga->title.'"', $chapter);

        return redirect()->route('admin.chapters.edit', $chapter)->with('status', $chapter->label().' created as a draft. Upload its pages, then publish it.');
    }

    public function edit(Chapter $chapter): View
    {
        $chapter->load(['manga', 'pages']);

        return view('admin.chapters.edit', ['chapter' => $chapter, 'manga' => $chapter->manga]);
    }

    public function update(ChapterRequest $request, Chapter $chapter): RedirectResponse
    {
        $data = $request->validated();

        if ($data['status'] === 'published' && $chapter->pages()->doesntExist()) {
            return back()->withInput()->withErrors(['status' => 'Upload at least one page before publishing this chapter.']);
        }

        $wasPublished = $chapter->status === 'published';
        $chapter->fill($data);
        if ($chapter->status === 'published' && ! $chapter->published_at) {
            $chapter->published_at = now();
        }
        $chapter->save();

        $action = ! $wasPublished && $chapter->status === 'published' ? 'chapter.published'
            : ($wasPublished && $chapter->status !== 'published' ? 'chapter.unpublished' : 'chapter.updated');
        ActivityLog::record($action, 'Updated '.$chapter->label().' of "'.$chapter->manga->title.'"', $chapter, ['status' => $chapter->status]);

        return redirect()->route('admin.chapters.edit', $chapter)->with('status', 'Chapter saved.');
    }

    /** Quick publish / unpublish toggle. */
    public function publish(Chapter $chapter): RedirectResponse
    {
        if ($chapter->status !== 'published') {
            if ($chapter->pages()->doesntExist()) {
                return back()->withErrors(['status' => 'Upload at least one page before publishing this chapter.']);
            }
            $chapter->status = 'published';
            $chapter->published_at ??= now();
            $message = $chapter->label().' is now published.';
            $action = 'chapter.published';
        } else {
            $chapter->status = 'draft';
            $message = $chapter->label().' is unpublished and hidden from readers.';
            $action = 'chapter.unpublished';
        }
        $chapter->save();
        ActivityLog::record($action, ucfirst(str_replace('chapter.', '', $action)).' '.$chapter->label().' of "'.$chapter->manga->title.'"', $chapter);

        return back()->with('status', $message);
    }

    public function destroy(Chapter $chapter): RedirectResponse
    {
        $manga = $chapter->manga;
        $label = $chapter->label();
        $dir = $chapter->storageDirectory();

        DB::transaction(fn () => $chapter->delete()); // pages cascade at the database level
        ImageStore::deleteDirectory($dir);
        ActivityLog::record('chapter.deleted', 'Deleted '.$label.' of "'.$manga->title.'"', $manga);

        return redirect()->route('admin.manga.chapters.index', $manga)->with('status', $label.' and its pages were deleted.');
    }
}
