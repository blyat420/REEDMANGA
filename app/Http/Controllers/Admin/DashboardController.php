<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Chapter;
use App\Models\CommunityPost;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\User;
use Illuminate\View\View;

/**
 * Every number here is a live count from the database. REED does not track page views
 * or reading activity, so no such metric is shown.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $mangaByStatus = Manga::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $chaptersByStatus = Chapter::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $postsByStatus = CommunityPost::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $stats = [
            'manga_published' => (int) ($mangaByStatus['published'] ?? 0),
            'manga_draft' => (int) ($mangaByStatus['draft'] ?? 0),
            'manga_trashed' => Manga::onlyTrashed()->count(),
            'chapters_published' => (int) ($chaptersByStatus['published'] ?? 0),
            'chapters_draft' => (int) ($chaptersByStatus['draft'] ?? 0),
            'genres' => Genre::count(),
            'readers' => User::where('role', User::ROLE_USER)->count(),
            'staff' => User::whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN])->count(),
            'posts' => (int) $postsByStatus->sum(),
            'posts_pending' => (int) ($postsByStatus['pending'] ?? 0),
        ];

        // Things that need an editor's attention.
        $attention = [
            'no_art' => Manga::whereNull('cover_image')->whereNull('banner_image')->orderBy('title')->get(['id', 'title']),
            'empty_published_chapters' => Chapter::published()->where('page_count', 0)->with('manga:id,title')->get(['id', 'manga_id', 'number']),
            'unverified' => Manga::where('metadata_verification_status', '!=', 'verified')->orderBy('title')->get(['id', 'title', 'metadata_verification_status']),
        ];

        $recentManga = Manga::with('updater:id,name')->latest('updated_at')->take(6)->get(['id', 'title', 'status', 'updated_at', 'updated_by']);
        $activity = ActivityLog::with('user:id,name')->latest('created_at')->latest('id')->take(8)->get();

        return view('admin.dashboard', compact('stats', 'attention', 'recentManga', 'activity'));
    }
}
