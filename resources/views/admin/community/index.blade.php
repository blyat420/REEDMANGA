@extends('admin.layout', ['title' => 'Community', 'crumbs' => [['Community', null]]])

@section('content')
<div class="page-actions">
    <p>Review, hide or delete community posts. Hidden posts disappear for everyone except moderators. @if ($site['community_require_approval'] === '1') New posts currently need approval. @else New posts appear straight away. @endif @if (auth()->user()->isSuperAdmin()) <a class="link" href="{{ route('admin.settings.edit') }}#community">Change this</a>@endif</p>
</div>

<nav class="tabs" aria-label="Filter posts by status">
    <a href="{{ route('admin.community.index', array_filter(['q' => $filters['q'] ?? null])) }}" @if (empty($filters['status'])) aria-current="page" @endif>All</a>
    @foreach (\App\Models\CommunityPost::STATUSES as $k => $v)
        <a href="{{ route('admin.community.index', array_filter(['status' => $k, 'q' => $filters['q'] ?? null])) }}" @if (($filters['status'] ?? '') === $k) aria-current="page" @endif>{{ $v }}@if ($k === 'pending' && $pendingCount) ({{ $pendingCount }})@endif</a>
    @endforeach
</nav>

<form class="filters" method="get">
    @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
    <div class="field grow"><label for="q">Search</label><input class="input" id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Post text or author name"></div>
    <button class="btn btn-secondary" type="submit"><x-icon name="search" />Search</button>
    @if (! empty($filters['q']))<a class="btn btn-ghost" href="{{ route('admin.community.index', array_filter(['status' => $filters['status'] ?? null])) }}">Clear</a>@endif
</form>

@if ($posts->isEmpty())
    <div class="card empty"><strong>No posts here</strong>{{ ($filters['status'] ?? '') === 'pending' ? 'Nothing is waiting for review.' : 'Posts written by readers will appear here.' }}</div>
@else
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th scope="col">Post</th><th scope="col">Author</th><th scope="col">Status</th><th scope="col">Activity</th><th scope="col">Posted</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($posts as $p)
                    <tr>
                        <td style="max-width: 380px"><a href="{{ route('admin.community.show', $p) }}">{{ Str::limit($p->content, 110) }}</a>@if ($p->manga)<div class="faint">About {{ $p->manga->title }}</div>@endif</td>
                        <td>{{ $p->user->name }}<div class="faint">{{ $p->user->email }}</div></td>
                        <td><span class="badge badge-{{ $p->status }}">{{ \App\Models\CommunityPost::STATUSES[$p->status] }}</span></td>
                        <td class="faint nowrap">{{ $p->likes_count }} {{ Str::plural('like', $p->likes_count) }} · {{ $p->comments_count }} {{ Str::plural('comment', $p->comments_count) }}</td>
                        <td class="faint nowrap" title="{{ $p->created_at->format('j M Y, H:i') }}">{{ $p->created_at->diffForHumans() }}</td>
                        <td class="actions">
                            @foreach (['published' => ['Approve', 'btn-success'], 'hidden' => ['Hide', 'btn-ghost']] as $to => [$lbl, $cls])
                                @continue($p->status === $to)
                                <form class="inline-form" method="POST" action="{{ route('admin.community.update', $p) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $to }}">
                                    <button class="btn {{ $cls }} btn-sm" type="submit">{{ $p->status === 'hidden' && $to === 'published' ? 'Restore' : $lbl }}</button>
                                </form>
                            @endforeach
                            <a class="icon-btn" href="{{ route('admin.community.show', $p) }}" aria-label="Open post" title="Open"><x-icon name="eye" /></a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $posts->links() }}
@endif
@endsection
