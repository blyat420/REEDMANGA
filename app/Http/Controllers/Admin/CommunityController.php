<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('moderate-community');

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(CommunityPost::STATUSES))],
        ]);
        $q = trim($filters['q'] ?? '');

        $posts = CommunityPost::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => Like::where($x, 'content', $q)->orWhereHas('user', fn ($u) => Like::where($u, 'name', $q))))
            ->when($filters['status'] ?? null, fn ($w, $s) => $w->where('status', $s))
            ->with(['user:id,name,email', 'manga:id,title'])
            ->withCount(['comments', 'likers as likes_count'])
            ->latest()->paginate(20)->withQueryString();

        $pendingCount = CommunityPost::where('status', 'pending')->count();

        return view('admin.community.index', compact('posts', 'filters', 'pendingCount'));
    }

    public function show(CommunityPost $post): View
    {
        Gate::authorize('moderate', $post);
        $post->load(['user:id,name,email,role', 'manga:id,title,slug', 'comments.user:id,name,email'])->loadCount(['likers as likes_count', 'savers as saves_count']);

        return view('admin.community.show', compact('post'));
    }

    public function update(Request $request, CommunityPost $post): RedirectResponse
    {
        Gate::authorize('moderate', $post);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(CommunityPost::STATUSES))]]);

        $post->status = $data['status'];
        $post->save();
        ActivityLog::record('community.post_'.$data['status'], 'Set a post by '.$post->user->name.' to "'.CommunityPost::STATUSES[$data['status']].'"', $post, ['excerpt' => Str::limit($post->content, 60)]);

        return back()->with('status', 'Post marked as '.strtolower(CommunityPost::STATUSES[$data['status']]).'.');
    }

    public function destroy(CommunityPost $post): RedirectResponse
    {
        Gate::authorize('moderate', $post);
        $author = $post->user->name;
        $excerpt = Str::limit($post->content, 60);
        $post->delete();
        ActivityLog::record('community.post_deleted', 'Deleted a post by '.$author, null, ['excerpt' => $excerpt]);

        return redirect()->route('admin.community.index')->with('status', 'Post deleted.');
    }

    public function updateComment(Request $request, CommunityComment $comment): RedirectResponse
    {
        Gate::authorize('moderate-community');
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(CommunityComment::STATUSES))]]);
        $comment->status = $data['status'];
        $comment->save();
        ActivityLog::record('community.comment_'.$data['status'], 'Set a comment by '.$comment->user->name.' to "'.CommunityComment::STATUSES[$data['status']].'"', $comment);

        return back()->with('status', 'Comment '.($data['status'] === 'hidden' ? 'hidden' : 'restored').'.');
    }

    public function destroyComment(CommunityComment $comment): RedirectResponse
    {
        Gate::authorize('moderate-community');
        $author = $comment->user->name;
        $comment->delete();
        ActivityLog::record('community.comment_deleted', 'Deleted a comment by '.$author);

        return back()->with('status', 'Comment deleted.');
    }
}
