<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Genre;
use App\Models\HomeItem;
use App\Models\Manga;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomepageController extends Controller
{
    public function index(): View
    {
        $items = HomeItem::with(['manga' => fn ($q) => $q->withTrashed()->select('id', 'title', 'slug', 'status', 'published_at', 'banner_image', 'cover_image', 'deleted_at')])
            ->orderBy('position')->orderBy('id')->get()->groupBy('section');

        return view('admin.homepage.index', [
            'sections' => HomeItem::SECTIONS,
            'items' => $items,
            'mangaOptions' => Manga::orderBy('title')->get(['id', 'title', 'status', 'banner_image']),
            'genres' => Genre::orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'section' => ['required', Rule::in(array_keys(HomeItem::SECTIONS))],
            'manga_id' => ['required', 'integer', Rule::exists('manga', 'id')->whereNull('deleted_at'),
                Rule::unique('home_items', 'manga_id')->where('section', $request->input('section'))],
            'blurb' => ['nullable', 'string', 'max:240'],
        ], ['manga_id.unique' => 'That manga is already in this section.', 'manga_id.required' => 'Choose a manga to add.']);

        $item = HomeItem::create($data + ['position' => (int) HomeItem::where('section', $data['section'])->max('position') + 1, 'is_active' => true]);
        $item->load('manga:id,title');
        ActivityLog::record('homepage.item_added', 'Added "'.$item->manga->title.'" to '.HomeItem::SECTIONS[$item->section], $item);

        $warning = $item->manga()->first()?->isPublic() ? '' : ' It stays hidden on the homepage until the manga is published.';

        return redirect()->route('admin.homepage.index')->with('status', 'Added to '.HomeItem::SECTIONS[$item->section].'.'.$warning);
    }

    public function update(Request $request, HomeItem $item): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'blurb' => ['sometimes', 'nullable', 'string', 'max:240'],
        ]);
        $item->update($data);
        ActivityLog::record('homepage.item_updated', 'Updated a '.HomeItem::SECTIONS[$item->section].' entry', $item, ['is_active' => $item->is_active]);

        return redirect()->route('admin.homepage.index')->with('status', 'Homepage entry saved.');
    }

    public function reorder(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'section' => ['required', Rule::in(array_keys(HomeItem::SECTIONS))],
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        $ids = HomeItem::where('section', $data['section'])->pluck('id')->sort()->values()->all();
        $order = array_map('intval', $data['order']);
        $check = $order;
        sort($check);
        if ($check !== $ids) {
            return $request->expectsJson()
                ? response()->json(['message' => 'The list changed. Reload and try again.'], 422)
                : back()->withErrors(['order' => 'The list changed. Reload and try again.']);
        }

        DB::transaction(function () use ($order) {
            foreach ($order as $i => $id) {
                HomeItem::whereKey($id)->update(['position' => $i + 1]);
            }
        });
        ActivityLog::record('homepage.reordered', 'Reordered '.HomeItem::SECTIONS[$data['section']]);

        return $request->expectsJson()
            ? response()->json(['message' => 'Order saved.'])
            : redirect()->route('admin.homepage.index')->with('status', 'Order saved.');
    }

    public function destroy(HomeItem $item): RedirectResponse
    {
        $section = HomeItem::SECTIONS[$item->section];
        $item->delete();
        ActivityLog::record('homepage.item_removed', 'Removed an entry from '.$section);

        return redirect()->route('admin.homepage.index')->with('status', 'Removed from '.$section.'. The manga itself is unchanged.');
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'promo_active' => ['boolean'],
            'promo_title' => ['nullable', 'string', 'max:80'],
            'promo_text' => ['nullable', 'string', 'max:200'],
            'promo_cta_label' => ['nullable', 'string', 'max:40'],
            'promo_cta_url' => ['nullable', 'string', 'max:300', 'regex:#^(/(?!/)[^\s]*|https?://[^\s]+)$#'],
            'home_show_picks' => ['boolean'],
            'home_show_recent' => ['boolean'],
            'home_show_genres' => ['boolean'],
            'home_genre_spotlight' => ['nullable', 'string', Rule::exists('genres', 'slug')],
        ], ['promo_cta_url.regex' => 'Use a site path like /premium or a full https:// link.']);

        foreach (['promo_active', 'home_show_picks', 'home_show_recent', 'home_show_genres'] as $flag) {
            $data[$flag] = $request->boolean($flag) ? '1' : '0';
        }
        SiteSetting::put($data);
        ActivityLog::record('settings.homepage', 'Updated homepage sections and promotion');

        return redirect()->route('admin.homepage.index')->with('status', 'Homepage settings saved.');
    }
}
