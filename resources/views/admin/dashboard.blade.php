@extends('admin.layout', ['title' => 'Dashboard'])

@section('content')
<div class="page-actions">
    <p>Everything here is counted live from the database. REED doesn't track page views or reads, so the dashboard doesn't show them.</p>
    <div class="btns">
        <a class="btn btn-primary" href="{{ route('admin.manga.create') }}"><x-icon name="plus" />Add manga</a>
        <a class="btn btn-secondary" href="{{ route('admin.chapters.overview') }}"><x-icon name="upload" />Upload chapter pages</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="{{ route('admin.manga.index', ['status' => 'published']) }}">
        <div class="stat-label">Published manga</div>
        <div class="stat-value">{{ $stats['manga_published'] }}</div>
        <div class="stat-note">{{ $stats['manga_draft'] }} {{ Str::plural('draft', $stats['manga_draft']) }}@if ($stats['manga_trashed']) · {{ $stats['manga_trashed'] }} in the trash @endif</div>
    </a>
    <a class="stat" href="{{ route('admin.chapters.overview') }}">
        <div class="stat-label">Published chapters</div>
        <div class="stat-value">{{ $stats['chapters_published'] }}</div>
        <div class="stat-note">{{ $stats['chapters_draft'] }} {{ Str::plural('draft', $stats['chapters_draft']) }}</div>
    </a>
    <a class="stat" href="{{ route('admin.genres.index') }}">
        <div class="stat-label">Genres</div>
        <div class="stat-value">{{ $stats['genres'] }}</div>
        <div class="stat-note">Used to filter the catalog</div>
    </a>
    <a class="stat" href="{{ route('admin.users.index') }}">
        <div class="stat-label">Reader accounts</div>
        <div class="stat-value">{{ $stats['readers'] }}</div>
        <div class="stat-note">{{ $stats['staff'] }} staff {{ Str::plural('account', $stats['staff']) }}</div>
    </a>
    <a class="stat" href="{{ route('admin.community.index', $stats['posts_pending'] ? ['status' => 'pending'] : []) }}">
        <div class="stat-label">Community posts</div>
        <div class="stat-value">{{ $stats['posts'] }}</div>
        <div class="stat-note">{{ $stats['posts_pending'] ? $stats['posts_pending'].' waiting for review' : 'None waiting for review' }}</div>
    </a>
</div>

<div class="grid-main">
    <div>
        <section class="card" aria-labelledby="attnHeading">
            <div class="card-head"><h2 id="attnHeading">Needs attention</h2></div>
            @php $nothing = $attention['no_art']->isEmpty() && $attention['empty_published_chapters']->isEmpty() && $attention['unverified']->isEmpty() && ! $stats['posts_pending']; @endphp
            @if ($nothing)
                <div class="empty"><strong>All clear</strong>Every manga has artwork, verified details and pages for its published chapters.</div>
            @else
                <ul class="list-plain">
                    @if ($stats['posts_pending'])
                        <li><a href="{{ route('admin.community.index', ['status' => 'pending']) }}">{{ $stats['posts_pending'] }} community {{ Str::plural('post', $stats['posts_pending']) }} waiting for review</a><span class="badge badge-pending">Pending</span></li>
                    @endif
                    @foreach ($attention['empty_published_chapters'] as $c)
                        <li><a href="{{ route('admin.chapters.edit', $c) }}">{{ $c->manga->title }}, {{ $c->label() }} is published with no pages</a><span class="badge badge-hidden">No pages</span></li>
                    @endforeach
                    @foreach ($attention['no_art'] as $m)
                        <li><a href="{{ route('admin.manga.edit', $m) }}">{{ $m->title }} has no cover or banner</a><span class="badge badge-draft">No artwork</span></li>
                    @endforeach
                    @foreach ($attention['unverified'] as $m)
                        <li><a href="{{ route('admin.manga.edit', $m) }}#metadata">Check the details of {{ $m->title }}</a><span class="badge badge-{{ $m->metadata_verification_status }}">{{ $m->verificationLabel() }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card" aria-labelledby="recentHeading">
            <div class="card-head"><h2 id="recentHeading">Recently edited manga</h2><a class="link" href="{{ route('admin.manga.index') }}">All manga</a></div>
            @if ($recentManga->isEmpty())
                <div class="empty"><strong>No manga yet</strong>Add the first title to start the catalog.<br><a class="btn btn-primary" href="{{ route('admin.manga.create') }}">Add manga</a></div>
            @else
                <ul class="list-plain">
                    @foreach ($recentManga as $m)
                        <li>
                            <a href="{{ route('admin.manga.show', $m) }}">{{ $m->title }}</a>
                            <span class="faint nowrap"><span class="badge badge-{{ $m->status }}">{{ \App\Models\Manga::STATUSES[$m->status] }}</span> {{ $m->updated_at->diffForHumans() }}{{ $m->updater ? ' by '.$m->updater->name : '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="card" aria-labelledby="actHeading">
        <div class="card-head"><h2 id="actHeading">Latest activity</h2><a class="link" href="{{ route('admin.activity') }}">Full log</a></div>
        @if ($activity->isEmpty())
            <div class="empty">Changes made in the admin will be listed here.</div>
        @else
            <ul class="list-plain">
                @foreach ($activity as $log)
                    <li style="display:block">
                        <div>{{ $log->description }}</div>
                        <div class="faint">{{ $log->user?->name ?? 'System' }} · <time datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('j M Y, H:i') }}">{{ $log->created_at->diffForHumans() }}</time></div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
