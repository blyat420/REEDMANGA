<?php

namespace App\Http\Controllers;

use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Models\Manga;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $view = in_array($request->query('view'), ['mine', 'saved'], true) && $user ? $request->query('view') : 'all';

        $posts = CommunityPost::query()
            ->visibleTo($user)
            ->when($view === 'mine', fn ($q) => $q->where('user_id', $user->id))
            ->when($view === 'saved', fn ($q) => $q->whereHas('savers', fn ($s) => $s->where('users.id', $user->id)))
            ->with([
                'user:id,name,avatar,role',
                'manga' => fn ($q) => $q->select('id', 'title', 'slug', 'cover_image', 'banner_image', 'status', 'published_at', 'deleted_at'),
                'visibleComments.user:id,name,avatar,role',
            ])
            ->withCount(['likers as likes_count', 'visibleComments as comments_count'])
            ->when($user, fn ($q) => $q->withExists([
                'likers as liked_by_me' => fn ($l) => $l->where('users.id', $user->id),
                'savers as saved_by_me' => fn ($s) => $s->where('users.id', $user->id),
            ]))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $mangaOptions = $user ? Manga::published()->orderBy('title')->get(['id', 'title']) : collect();

        return view('community.index', compact('posts', 'view', 'mangaOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:'.CommunityPost::MAX_LENGTH],
            'manga_id' => ['nullable', 'integer'],
        ], [
            'content.required' => 'Write something before posting.',
            'content.max' => 'Posts can be up to '.CommunityPost::MAX_LENGTH.' characters.',
        ]);

        // Only allow linking a title the public can actually see.
        $mangaId = ! empty($data['manga_id']) && Manga::published()->whereKey($data['manga_id'])->exists() ? (int) $data['manga_id'] : null;

        $post = new CommunityPost(['content' => trim($data['content']), 'manga_id' => $mangaId]);
        $post->user()->associate($request->user());
        $post->status = SiteSetting::bool('community_require_approval') ? 'pending' : 'published';
        $post->save();

        return redirect()->route('community')->with('toast', $post->status === 'pending'
            ? 'Posted. A moderator will review it before others can see it.'
            : 'Posted to the community.');
    }

    public function comment(Request $request, CommunityPost $post): RedirectResponse
    {
        abort_unless($post->status === 'published', 404);

        $data = $request->validate([
            'content' => ['required', 'string', 'min:1', 'max:'.CommunityComment::MAX_LENGTH],
        ], [
            'content.required' => 'Write a comment before sending.',
            'content.max' => 'Comments can be up to '.CommunityComment::MAX_LENGTH.' characters.',
        ]);

        $comment = new CommunityComment(['content' => trim($data['content'])]);
        $comment->post()->associate($post);
        $comment->user()->associate($request->user());
        $comment->status = 'published';
        $comment->save();

        return redirect()->to($this->backUrl(route('community'), 'post-'.$post->id))->with('toast', 'Comment added.');
    }

    public function like(Request $request, CommunityPost $post): JsonResponse|RedirectResponse
    {
        abort_unless($post->status === 'published', 404);
        $result = $post->likers()->toggle($request->user()->id);
        $active = count($result['attached']) > 0;

        return $this->toggleResponse($request, $post, $active, $post->likers()->count(), $active ? 'Liked.' : 'Like removed.');
    }

    public function save(Request $request, CommunityPost $post): JsonResponse|RedirectResponse
    {
        abort_unless($post->status === 'published', 404);
        $result = $post->savers()->toggle($request->user()->id);
        $active = count($result['attached']) > 0;

        return $this->toggleResponse($request, $post, $active, null, $active ? 'Saved to your list.' : 'Removed from your saved posts.');
    }

    public function destroy(Request $request, CommunityPost $post): RedirectResponse
    {
        Gate::authorize('delete', $post);
        $post->delete();

        return redirect()->to($this->backUrl(route('community')))->with('toast', 'Your post was deleted.');
    }

    public function destroyComment(Request $request, CommunityComment $comment): RedirectResponse
    {
        abort_unless($request->user()->id === $comment->user_id, 403);
        $postId = $comment->post_id;
        $comment->delete();

        return redirect()->to($this->backUrl(route('community'), 'post-'.$postId))->with('toast', 'Your comment was deleted.');
    }

    private function toggleResponse(Request $request, CommunityPost $post, bool $active, ?int $count, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['active' => $active, 'count' => $count, 'message' => $message]);
        }

        return redirect()->to($this->backUrl(route('community'), 'post-'.$post->id))->with('toast', $message);
    }
}
