<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Chapter;
use App\Models\ChapterPage;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChapterPageController extends Controller
{
    /** Upload one or more pages; they are appended after the existing pages, in natural filename order. */
    public function store(Request $request, Chapter $chapter): RedirectResponse|JsonResponse
    {
        $max = (int) config('reed.uploads.pages_per_upload');
        $request->validate([
            'pages' => ['required', 'array', 'min:1', 'max:'.$max],
            'pages.*' => ImageStore::rules(config('reed.uploads.page_max_kb'), true),
        ], [
            'pages.required' => 'Choose at least one page image to upload.',
            'pages.max' => 'Upload at most '.$max.' pages at a time.',
            'pages.*.max' => 'Each page must be '.(config('reed.uploads.page_max_kb') / 1024).' MB or smaller.',
            'pages.*.mimes' => 'Pages must be JPG, PNG or WebP images.',
            'pages.*.mimetypes' => 'Pages must be JPG, PNG or WebP images.',
            'pages.*.image' => 'Every file must be an image.',
            'pages.*.dimensions' => 'One of the images is too large in pixels.',
        ]);

        $files = $request->file('pages');
        usort($files, fn ($a, $b) => strnatcasecmp($a->getClientOriginalName(), $b->getClientOriginalName()));

        $stored = [];
        try {
            DB::transaction(function () use ($chapter, $files, &$stored) {
                $next = (int) $chapter->pages()->lockForUpdate()->max('page_number');
                foreach ($files as $file) {
                    $info = ImageStore::store($file, $chapter->storageDirectory());
                    $stored[] = $info['path'];
                    $chapter->pages()->create([
                        'image_path' => $info['path'],
                        'page_number' => ++$next,
                        'original_filename' => $info['original'],
                        'width' => $info['width'],
                        'height' => $info['height'],
                        'size_bytes' => $info['size'],
                    ]);
                }
                $chapter->refreshPageCount();
            });
        } catch (\Throwable $e) {
            array_map([ImageStore::class, 'delete'], $stored);
            report($e);

            return back()->withErrors(['pages' => 'The pages could not be saved. Nothing was added; try again.']);
        }

        ActivityLog::record('chapter.pages_uploaded', 'Uploaded '.count($files).' page(s) to '.$chapter->label().' of "'.$chapter->manga->title.'"', $chapter);
        $message = count($files).' page'.(count($files) === 1 ? '' : 's').' uploaded.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'redirect' => route('admin.chapters.edit', $chapter)])
            : redirect()->route('admin.chapters.edit', $chapter)->with('status', $message);
    }

    /** Save a new page order: "order" must list every page id of this chapter exactly once. */
    public function reorder(Request $request, Chapter $chapter): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['order' => ['required', 'array'], 'order.*' => ['integer']]);
        $order = array_map('intval', $data['order']);
        $ids = $chapter->pages()->pluck('id')->all();

        sort($ids);
        $check = $order;
        sort($check);
        if ($check !== $ids) {
            $error = 'The page list changed while you were editing. Reload the page and try again.';

            return $request->expectsJson() ? response()->json(['message' => $error], 422) : back()->withErrors(['order' => $error]);
        }

        DB::transaction(function () use ($chapter, $order) {
            foreach ($order as $i => $id) {
                ChapterPage::whereKey($id)->where('chapter_id', $chapter->id)->update(['page_number' => $i + 1]);
            }
        });
        ActivityLog::record('chapter.pages_reordered', 'Reordered pages of '.$chapter->label().' of "'.$chapter->manga->title.'"', $chapter);

        return $request->expectsJson()
            ? response()->json(['message' => 'Page order saved.'])
            : redirect()->route('admin.chapters.edit', $chapter)->with('status', 'Page order saved.');
    }

    public function destroy(ChapterPage $page): RedirectResponse
    {
        $chapter = $page->chapter;
        $path = $page->image_path;

        DB::transaction(function () use ($page, $chapter) {
            $page->delete();
            // Close the gap so page numbers stay 1..n.
            $chapter->pages()->get()->each(function (ChapterPage $p, int $i) {
                if ($p->page_number !== $i + 1) {
                    $p->update(['page_number' => $i + 1]);
                }
            });
            $chapter->refreshPageCount();
        });
        ImageStore::delete($path);
        ActivityLog::record('chapter.page_deleted', 'Deleted a page from '.$chapter->label().' of "'.$chapter->manga->title.'"', $chapter);

        $note = $chapter->status === 'published' && $chapter->page_count === 0
            ? ' This published chapter now has no pages; readers will see a notice that its artwork has not been added yet.'
            : '';

        return redirect()->route('admin.chapters.edit', $chapter)->with('status', 'Page deleted.'.$note);
    }
}
