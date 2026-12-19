@extends('layouts.app', ['title' => 'Community'])

@section('content')
<div class="container page">
    <div class="community-layout">
        <div class="page-head"><div><h1>Community</h1><p>Recommend a series, ask for suggestions, or talk about the latest chapter.</p></div></div>

        @auth
            <section class="panel composer" aria-labelledby="composerHeading">
                <h2 id="composerHeading" class="sr-only">Write a post</h2>
                <form method="POST" action="{{ route('community.store') }}" novalidate data-validate>
                    @csrf
                    <div class="field @error('content') has-error @enderror">
                        <div style="display:flex; justify-content:space-between; align-items:baseline">
                            <label for="content">Your post</label>
                            <span class="counter" data-counter-for="content" aria-live="polite"></span>
                        </div>
                        <textarea class="textarea" id="content" name="content" required minlength="2" maxlength="{{ \App\Models\CommunityPost::MAX_LENGTH }}" data-counter="{{ \App\Models\CommunityPost::MAX_LENGTH }}" placeholder="What are you reading?" @error('content') aria-invalid="true" @enderror>{{ old('content') }}</textarea>
                        @error('content')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-actions">
                        <div class="field" style="margin:0; min-width: 220px; flex: 1">
                            <label for="manga_id" class="sr-only">About a series (optional)</label>
                            <select class="select" id="manga_id" name="manga_id">
                                <option value="">Not about a specific series</option>
                                @foreach ($mangaOptions as $m)
                                    <option value="{{ $m->id }}" @selected((string) old('manga_id') === (string) $m->id)>{{ $m->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-primary" type="submit" data-loading-text>Post</button>
                    </div>
                    @if ($site['community_require_approval'] === '1')
                        <p class="hint" style="margin-top: 12px">New posts are reviewed by a moderator before others can see them.</p>
                    @endif
                </form>
            </section>
        @else
            <div class="notice"><x-icon name="user" /><p><a class="text-link" href="{{ route('login') }}">Sign in</a> or <a class="text-link" href="{{ route('register') }}">create a free account</a> to post, comment, like and save posts.</p></div>
        @endauth

        <nav class="tabs" aria-label="Community views">
            <a href="{{ route('community') }}" @if ($view === 'all') aria-current="page" @endif>All posts</a>
            @auth
                <a href="{{ route('community', ['view' => 'mine']) }}" @if ($view === 'mine') aria-current="page" @endif>My posts</a>
                <a href="{{ route('community', ['view' => 'saved']) }}" @if ($view === 'saved') aria-current="page" @endif>Saved</a>
            @endauth
        </nav>

        @forelse ($posts as $post)
            @php $mine = auth()->id() === $post->user_id; @endphp
            <article class="post" id="post-{{ $post->id }}">
                <header class="post-head">
                    <span class="avatar">@if ($post->user->avatarUrl())<img src="{{ $post->user->avatarUrl() }}" alt="" width="40" height="40" loading="lazy">@else{{ $post->user->initial() }}@endif</span>
                    <div>
                        <div class="post-author">
                            {{ $post->user->name }}
                            @if ($post->user->isStaff())<span class="badge badge-gold no-dot">REED team</span>@endif
                            @if ($post->status === 'pending')<span class="badge badge-hiatus">Pending review</span>@endif
                        </div>
                        <time class="post-time" datetime="{{ $post->created_at->toIso8601String() }}" title="{{ $post->created_at->format('j M Y, H:i') }}">{{ $post->created_at->diffForHumans() }}</time>
                    </div>
                </header>
                <p class="post-text">{{ $post->content }}</p>
                @if ($post->manga && $post->manga->isPublic())
                    <a class="post-manga" href="{{ route('manga.show', $post->manga->slug) }}">
                        <span class="cover">@include('partials.cover', ['manga' => $post->manga, 'alt' => ''])</span>
                        <span><strong>{{ $post->manga->title }}</strong><span>View series</span></span>
                    </a>
                @endif

                <div class="post-actions">
                    @if ($post->status === 'published')
                        @auth
                            <form method="POST" action="{{ route('community.like', $post) }}" data-toggle-form="like">
                                @csrf
                                <button class="action-btn" type="submit" aria-pressed="{{ $post->liked_by_me ? 'true' : 'false' }}" aria-label="Like this post, {{ $post->likes_count }} {{ Str::plural('like', $post->likes_count) }}">
                                    <x-icon name="heart" /><span data-count>{{ $post->likes_count }}</span>
                                </button>
                            </form>
                        @else
                            <span class="action-btn" title="Sign in to like posts"><x-icon name="heart" /><span>{{ $post->likes_count }}</span><span class="sr-only"> likes</span></span>
                        @endauth
                        <a class="action-btn" href="#comments-{{ $post->id }}" data-open-comments="{{ $post->id }}"><x-icon name="comment" /><span>{{ $post->comments_count }}</span><span class="action-label"> {{ Str::plural('comment', $post->comments_count) }}</span></a>
                        <span class="spacer"></span>
                        @auth
                            <form method="POST" action="{{ route('community.save', $post) }}" data-toggle-form="save">
                                @csrf
                                <button class="action-btn" type="submit" aria-pressed="{{ $post->saved_by_me ? 'true' : 'false' }}"><x-icon name="bookmark" /><span class="action-label" data-save-label>{{ $post->saved_by_me ? 'Saved' : 'Save' }}</span></button>
                            </form>
                        @endauth
                    @else
                        <span class="spacer"></span>
                    @endif
                    @if ($mine)
                        <form method="POST" action="{{ route('community.destroy', $post) }}" data-confirm="Delete this post? Its comments will be deleted too.">
                            @csrf
                            @method('DELETE')
                            <button class="action-btn danger" type="submit"><x-icon name="trash" /><span class="action-label">Delete</span></button>
                        </form>
                    @endif
                </div>

                @if ($post->status === 'published')
                    <details class="comments" id="comments-{{ $post->id }}" @if ($post->comments_count > 0 && $post->comments_count <= 2) open @endif>
                        <summary class="faint">{{ $post->comments_count ? 'Show '.$post->comments_count.' '.Str::plural('comment', $post->comments_count) : 'Add a comment' }}</summary>
                        @foreach ($post->visibleComments as $comment)
                            <div class="comment">
                                <span class="avatar sm">@if ($comment->user->avatarUrl())<img src="{{ $comment->user->avatarUrl() }}" alt="" width="30" height="30" loading="lazy">@else{{ $comment->user->initial() }}@endif</span>
                                <div class="comment-body">
                                    <div class="post-author" style="font-size: var(--fs-xs)">{{ $comment->user->name }} <time class="post-time" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time></div>
                                    <p>{{ $comment->content }}</p>
                                </div>
                                @if (auth()->id() === $comment->user_id)
                                    <form method="POST" action="{{ route('community.comment.destroy', $comment) }}" data-confirm="Delete your comment?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-btn danger" type="submit" aria-label="Delete your comment"><x-icon name="trash" /></button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                        @auth
                            <form class="comment-form" method="POST" action="{{ route('community.comment', $post) }}" novalidate data-validate>
                                @csrf
                                <label class="sr-only" for="comment-{{ $post->id }}">Write a comment</label>
                                <textarea class="textarea" id="comment-{{ $post->id }}" name="content" required maxlength="{{ \App\Models\CommunityComment::MAX_LENGTH }}" placeholder="Write a comment"></textarea>
                                <button class="btn btn-secondary" type="submit">Comment</button>
                            </form>
                        @else
                            <p class="faint" style="padding: 8px 0"><a class="text-link" href="{{ route('login') }}">Sign in</a> to comment.</p>
                        @endauth
                    </details>
                @else
                    <p class="faint">Only you can see this post until a moderator approves it.</p>
                @endif
            </article>
        @empty
            <div class="empty-state" style="margin-top: 24px">
                <x-icon name="comment" class="empty-icon" />
                @if ($view === 'saved')
                    <h2>No saved posts</h2><p>Use Save on any post to keep it here.</p>
                @elseif ($view === 'mine')
                    <h2>You haven't posted yet</h2><p>Your posts will appear here once you share something.</p>
                @else
                    <h2>No posts yet</h2><p>Be the first to recommend a series or start a discussion.</p>
                    @guest<div class="form-actions"><a class="btn btn-primary" href="{{ route('register') }}">Create an account</a></div>@endguest
                @endif
            </div>
        @endforelse

        {{ $posts->links() }}
    </div>
</div>
@endsection
