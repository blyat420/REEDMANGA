@extends('admin.layout', ['title' => $manga->title, 'crumbs' => [['Manga', route('admin.manga.index')], [$manga->title, null]]])

@section('content')
<div class="page-actions">
    <div class="btns">
        <span class="badge badge-{{ $manga->status }}">{{ \App\Models\Manga::STATUSES[$manga->status] }}</span>
        <span class="badge badge-{{ $manga->publication_status }}">{{ $manga->publicationLabel() }}</span>
        <span class="badge badge-{{ $manga->metadata_verification_status }}">Details: {{ strtolower($manga->verificationLabel()) }}</span>
    </div>
    <div class="btns">
        @if ($manga->isPublic())
            <a class="btn btn-ghost" href="{{ route('manga.show', $manga->slug) }}" target="_blank" rel="noopener"><x-icon name="external" />View on site<span class="sr-only"> (opens in a new tab)</span></a>
        @endif
        <a class="btn btn-secondary" href="{{ route('admin.manga.chapters.index', $manga) }}"><x-icon name="book" />Chapters</a>
        <a class="btn btn-primary" href="{{ route('admin.manga.edit', $manga) }}"><x-icon name="edit" />Edit</a>
    </div>
</div>

@if ($manga->status === 'published' && ! $manga->isPublic())
    <div class="alert alert-warning"><x-icon name="alert" /><div>This manga is set to Published but isn't visible yet because its publish time is in the future.</div></div>
@endif

<div class="grid-main">
    <div>
        <section class="card" aria-labelledby="detailsHeading">
            <div class="card-head"><h2 id="detailsHeading">Details</h2></div>
            <dl class="meta-list">
                <dt>Slug</dt><dd>/manga/{{ $manga->slug }}</dd>
                <dt>Alternative titles</dt><dd>{{ implode(' / ', $manga->alternativeTitleList()) ?: '—' }}</dd>
                <dt>Story by</dt><dd>{{ $manga->author ?: 'Not set' }}</dd>
                <dt>Art by</dt><dd>{{ $manga->artist ?: 'Not set' }}</dd>
                <dt>Format</dt><dd>{{ $manga->format ?: 'Not set' }}</dd>
                <dt>First published</dt><dd>{{ $manga->release_year ?: 'Not set' }}</dd>
                <dt>Genres</dt><dd>{{ $manga->genres->pluck('name')->join(', ') ?: 'None' }}</dd>
                <dt>Source</dt><dd>@if ($manga->metadata_source)<a class="link" href="{{ $manga->metadata_source }}" target="_blank" rel="noopener noreferrer">{{ Str::limit($manga->metadata_source, 70) }}</a>@else Not set @endif</dd>
            </dl>
            <h3 style="font-size: .875rem; margin: 18px 0 6px">Synopsis</h3>
            <p class="post-body muted">{{ $manga->synopsis ?: 'No synopsis yet.' }}</p>
            @if ($manga->metadata_notes)
                <h3 style="font-size: .875rem; margin: 18px 0 6px">Internal notes</h3>
                <p class="post-body muted">{{ $manga->metadata_notes }}</p>
            @endif
        </section>

        <section class="card" aria-labelledby="chHeading">
            <div class="card-head">
                <h2 id="chHeading">Latest chapters <span class="faint">({{ $manga->chapters_count }} in total)</span></h2>
                <a class="btn btn-secondary btn-sm" href="{{ route('admin.manga.chapters.create', $manga) }}"><x-icon name="plus" />Add chapter</a>
            </div>
            @if ($chapters->isEmpty())
                <div class="empty"><strong>No chapters yet</strong>Add a chapter, upload its pages, then publish it.</div>
            @else
                <ul class="list-plain">
                    @foreach ($chapters as $c)
                        <li>
                            <a href="{{ route('admin.chapters.edit', $c) }}">{{ $c->label() }}{{ $c->title ? ': '.$c->title : '' }}</a>
                            <span class="nowrap"><span class="faint">{{ $c->page_count }} {{ Str::plural('page', $c->page_count) }}</span> <span class="badge badge-{{ $c->status }}">{{ \App\Models\Chapter::STATUSES[$c->status] }}</span></span>
                        </li>
                    @endforeach
                </ul>
                <p style="margin-top: 10px"><a class="link" href="{{ route('admin.manga.chapters.index', $manga) }}">Manage all chapters</a></p>
            @endif
        </section>
    </div>

    <div>
        <section class="card" aria-labelledby="artHeading">
            <div class="card-head"><h2 id="artHeading">Artwork</h2></div>
            <div style="display:flex; gap: 12px; align-items:flex-start">
                <div class="image-preview">@if ($manga->coverUrl())<img src="{{ $manga->coverUrl() }}" alt="Cover">@else No cover @endif</div>
                <div class="image-preview wide">@if ($manga->bannerUrl())<img src="{{ $manga->bannerUrl() }}" alt="Banner">@else No banner @endif</div>
            </div>
        </section>
        <section class="card" aria-labelledby="histHeading">
            <div class="card-head"><h2 id="histHeading">History</h2></div>
            <dl class="meta-list">
                <dt>Created</dt><dd>{{ $manga->created_at->format('j M Y, H:i') }}{{ $manga->creator ? ' by '.$manga->creator->name : '' }}</dd>
                <dt>Updated</dt><dd>{{ $manga->updated_at->format('j M Y, H:i') }}{{ $manga->updater ? ' by '.$manga->updater->name : '' }}</dd>
                <dt>Published</dt><dd>{{ $manga->published_at ? $manga->published_at->format('j M Y, H:i') : 'Never' }}</dd>
            </dl>
        </section>
        @can('delete', $manga)
            <section class="card danger-zone" aria-labelledby="dzHeading">
                <div class="card-head"><h2 id="dzHeading">Move to trash</h2></div>
                <p class="muted" style="margin-bottom: 12px">Hides the manga from the public site and the API. Chapters and images are kept, and it can be restored from the trash.</p>
                <form method="POST" action="{{ route('admin.manga.destroy', $manga) }}" data-confirm="Move “{{ $manga->title }}” to the trash? It disappears from the public site until restored.">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit"><x-icon name="trash" />Move to trash</button>
                </form>
            </section>
        @endcan
    </div>
</div>
@endsection
