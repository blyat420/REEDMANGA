<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $area = (string) $request->query('area', '');
        $areas = ['manga' => 'Manga', 'chapter' => 'Chapters', 'genre' => 'Genres', 'homepage' => 'Homepage', 'community' => 'Community', 'user' => 'Users', 'settings' => 'Settings', 'account' => 'Account'];
        if (! array_key_exists($area, $areas)) {
            $area = '';
        }

        $logs = ActivityLog::with('user:id,name')
            ->when($area !== '', fn ($q) => $q->where('action', 'like', $area.'.%'))
            ->latest('created_at')->latest('id')
            ->paginate(30)->withQueryString();

        return view('admin.activity.index', compact('logs', 'areas', 'area'));
    }
}
