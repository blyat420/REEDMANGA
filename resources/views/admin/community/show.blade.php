@extends('admin.layout', ['title' => 'Post by '.$post->user->name, 'crumbs' => [['Community', route('admin.community.index')], ['Post #'.$post->id, null]]])

@section('content')
<div class="grid-main">
    <div>
        <section class="card" aria-labelledby="pHeading">
            <div class="card-head">
                <h2 id="pHeading">Post</h2>
                <span class="badge badge-{{ $post->status }}">{{ \App\Models\CommunityPost::STATUSES[$post->status] }}</span>
            </div>
            <p class="post-body">{{ $post->content }}</p>
            <p class="faint" style="margin-top: 12px">
                Posted {{ $post->created_at->format('j M Y, H:i') }} · {{ $post->likes_count }} {{ Str::plural('like', $post->likes_count) }} · saved by {{ $post->saves_count }}
                @if ($post->manga) · about <a class="link" href="{{ route('admin.manga.show', $post->manga) }}">{{ $post->manga->title }}</a>@endif
            </p>
        </section>

        <section class="card" aria-labelledby="cHeading">
            <div class="card-head"><h2 id="cHeading">Comments ({{ $post->comments->count() }})</h2></div>
            @forelse ($post->comments as $c)
                <article class="comment-row">
                    <header>
                        <strong>{{ $c->user->name }}</strong>
                        <span class="faint">{{ $c->user->email }} · {{ $c->created_at->format('j M Y, H:i') }}</span>
                        <span class="badge badge-{{ $c->status }}">{{ \App\Models\CommunityComment::STATUSES[$c->status] }}</span>
                    </header>
                    <p class="post-body">{{ $c->content }}</p>
                    <div class="form-actions" style="margin-top: 8px">
                        <form method="POST" action="{{ route('admin.community.comments.update', $c) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $c->status === 'hidden' ? 'published' : 'hidden' }}">
                            <button class="btn btn-ghost btn-sm" type="submit">{{ $c->status === 'hidden' ? 'Restore' : 'Hide' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.community.comments.destroy', $c) }}" data-confirm="Delete this comment permanently?">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="empty">No comments on this post.</div>
            @endforelse
        </section>
    </div>

    <div>
        <section class="card" aria-labelledby="aHeading">
            <div class="card-head"><h2 id="aHeading">Author</h2></div>
            <dl class="meta-list">
                <dt>Name</dt><dd><a class="link" href="{{ route('admin.users.show', $post->user) }}">{{ $post->user->name }}</a></dd>
                <dt>Email</dt><dd>{{ $post->user->email }}</dd>
                <dt>Role</dt><dd>{{ $post->user->roleLabel() }}</dd>
            </dl>
        </section>
        <section class="card" aria-labelledby="mHeading">
            <div class="card-head"><h2 id="mHeading">Moderate</h2></div>
            <form method="POST" action="{{ route('admin.community.update', $post) }}" style="margin-bottom: 16px">
                @csrf @method('PATCH')
                <div class="field">
                    <label for="status">Status</label>
                    <select class="select" id="status" name="status">
                        @foreach (\App\Models\CommunityPost::STATUSES as $k => $v)<option value="{{ $k }}" @selected($post->status === $k)>{{ $v }}</option>@endforeach
                    </select>
                    <p class="hint">Published: everyone sees it. Pending: only the author. Hidden: only moderators.</p>
                </div>
                <button class="btn btn-primary" type="submit">Save status</button>
            </form>
            <form method="POST" action="{{ route('admin.community.destroy', $post) }}" data-confirm="Delete this post and its comments permanently?">
                @csrf @method('DELETE')
                <button class="btn btn-danger" type="submit"><x-icon name="trash" />Delete post</button>
            </form>
        </section>
    </div>
</div>
@endsection
