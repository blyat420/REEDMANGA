@extends('admin.layout', ['title' => 'Manga', 'crumbs' => [['Manga', null]]])

@section('content')
<div class="page-actions">
    <p>Every title in the catalog. Drafts and trashed titles are never shown on the public site.</p>
    <div class="btns">
        @if ($trashCount)
            <a class="btn btn-ghost" href="{{ route('admin.manga.trash') }}"><x-icon name="trash" />Trash ({{ $trashCount }})</a>
        @endif
        <a class="btn btn-primary" href="{{ route('admin.manga.create') }}"><x-icon name="plus" />Add manga</a>
    </div>
</div>

<form class="filters" method="get" data-autosubmit>
    <div class="field grow">
        <label for="q">Search</label>
        <input class="input" id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Title or alternative title" maxlength="100">
    </div>
    <div class="field">
        <label for="status">Visibility</label>
        <select class="select" id="status" name="status">
            <option value="">Any</option>
            @foreach (\App\Models\Manga::STATUSES as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="publication_status">Publication</label>
        <select class="select" id="publication_status" name="publication_status">
            <option value="">Any</option>
            @foreach (\App\Models\Manga::PUBLICATION_STATUSES as $k => $v)<option value="{{ $k }}" @selected(($filters['publication_status'] ?? '') === $k)>{{ $v }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="genre">Genre</label>
        <select class="select" id="genre" name="genre">
            <option value="">Any</option>
            @foreach ($genres as $g)<option value="{{ $g->id }}" @selected((string) ($filters['genre'] ?? '') === (string) $g->id)>{{ $g->name }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="sort">Sort</label>
        <select class="select" id="sort" name="sort">
            @foreach ($sorts as $k => $v)<option value="{{ $k }}" @selected(($filters['sort'] ?? 'updated') === $k)>{{ $v }}</option>@endforeach
        </select>
    </div>
    <button class="btn btn-secondary" type="submit"><x-icon name="search" />Filter</button>
    @if (array_filter($filters))
        <a class="btn btn-ghost" href="{{ route('admin.manga.index') }}">Clear</a>
    @endif
</form>

@if ($manga->isEmpty())
    <div class="card empty">
        @if (array_filter($filters))
            <strong>No manga match these filters</strong>Try a different search or clear the filters.
            <br><a class="btn btn-secondary" href="{{ route('admin.manga.index') }}">Clear filters</a>
        @else
            <strong>The catalog is empty</strong>Add the first manga to get started.
            <br><a class="btn btn-primary" href="{{ route('admin.manga.create') }}">Add manga</a>
        @endif
    </div>
@else
    <p class="result-meta">{{ $manga->total() }} {{ Str::plural('title', $manga->total()) }}</p>
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr><th scope="col">Title</th><th scope="col">Visibility</th><th scope="col">Publication</th><th scope="col">Chapters</th><th scope="col">Details</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                @foreach ($manga as $m)
                    <tr>
                        <td>
                            <a class="title-cell" href="{{ route('admin.manga.show', $m) }}">
                                <span class="thumb">@if ($m->artUrl())<img src="{{ $m->artUrl() }}" alt="" loading="lazy">@else{{ $m->initials() }}@endif</span>
                                <span><strong>{{ $m->title }}</strong><span>{{ $m->genres->pluck('name')->join(', ') ?: 'No genres' }}</span></span>
                            </a>
                        </td>
                        <td><span class="badge badge-{{ $m->status }}">{{ \App\Models\Manga::STATUSES[$m->status] }}</span></td>
                        <td><span class="badge badge-{{ $m->publication_status }}">{{ $m->publicationLabel() }}</span></td>
                        <td class="mono">{{ $m->chapters_count }}@if ($m->chapters_max_number) <span class="faint">(latest {{ \App\Models\Chapter::formatNumber($m->chapters_max_number) }})</span>@endif</td>
                        <td><span class="badge badge-{{ $m->metadata_verification_status }}">{{ $m->verificationLabel() }}</span></td>
                        <td class="nowrap faint" title="{{ $m->updated_at->format('j M Y, H:i') }}">{{ $m->updated_at->diffForHumans() }}</td>
                        <td class="actions">
                            <a class="icon-btn" href="{{ route('admin.manga.chapters.index', $m) }}" title="Chapters" aria-label="Chapters of {{ $m->title }}"><x-icon name="book" /></a>
                            <a class="icon-btn" href="{{ route('admin.manga.edit', $m) }}" title="Edit" aria-label="Edit {{ $m->title }}"><x-icon name="edit" /></a>
                            @if ($m->isPublic())
                                <a class="icon-btn" href="{{ route('manga.show', $m->slug) }}" target="_blank" rel="noopener" title="View on site" aria-label="View {{ $m->title }} on the public site (opens in a new tab)"><x-icon name="external" /></a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $manga->links() }}
@endif
@endsection
