@php
    $first = $chapters->last();   // chapters are sorted newest first
    $latest = $chapters->first();
    $alt = $manga->alternativeTitleList();
    $na = 'Not available';
@endphp
@extends('layouts.app', ['title' => $manga->title, 'description' => $manga->synopsis ? Str::limit($manga->synopsis, 155) : $manga->title.' on REED'])

@section('content')
<article data-manga="{{ $manga->slug }}" data-manga-title="{{ $manga->title }}">
    <header class="detail-hero">
        @if ($manga->bannerUrl())
            <div class="detail-backdrop" aria-hidden="true"><img src="{{ $manga->bannerUrl() }}" alt="" width="911" height="602"></div>
        @endif
        <div class="container detail-grid">
            <div class="detail-cover">
                <div class="cover">@include('partials.cover', ['manga' => $manga, 'alt' => 'Artwork for '.$manga->title, 'eager' => true])</div>
            </div>
            <div class="detail-info">
                <nav class="faint" aria-label="Breadcrumb" style="margin-bottom: 8px"><a class="text-link" href="{{ route('catalog') }}">Browse</a> / <span aria-current="page">{{ $manga->title }}</span></nav>
                <h1>{{ $manga->title }}</h1>
                @if ($alt)
                    <p class="alt-titles"><span class="sr-only">Also known as: </span>{{ implode(' / ', $alt) }}</p>
                @endif
                <div class="detail-badges">
                    <span class="badge badge-{{ $manga->publication_status }}">{{ $manga->publicationLabel() }}</span>
                    @if ($manga->format)<span class="badge no-dot">{{ $manga->format }}</span>@endif
                    <span class="badge no-dot">{{ $chapters->count() }} {{ Str::plural('chapter', $chapters->count()) }} on REED</span>
                </div>

                <dl class="facts">
                    <div><dt>Story</dt><dd @class(['unknown' => ! $manga->author])>{{ $manga->author ?: $na }}</dd></div>
                    <div><dt>Art</dt><dd @class(['unknown' => ! $manga->artist])>{{ $manga->artist ?: $na }}</dd></div>
                    <div><dt>First published</dt><dd @class(['unknown' => ! $manga->release_year])>{{ $manga->release_year ?: $na }}</dd></div>
                    <div><dt>Latest on REED</dt><dd @class(['unknown' => ! $latest])>{{ $latest ? $latest->label() : 'No chapters yet' }}</dd></div>
                </dl>

                @if ($manga->genres->isNotEmpty())
                    <ul class="tag-list" style="margin-bottom: 20px" aria-label="Genres">
                        @foreach ($manga->genres as $g)
                            <li><a class="tag" href="{{ route('genres.show', $g->slug) }}">{{ $g->name }}</a></li>
                        @endforeach
                    </ul>
                @endif

                <h2 class="sr-only">Synopsis</h2>
                <p class="synopsis">{{ $manga->synopsis ?: 'A synopsis for this series has not been added yet.' }}</p>

                <div class="detail-actions">
                    @if ($first)
                        <a class="btn btn-primary" href="{{ route('reader', [$manga->slug, $first->displayNumber()]) }}" data-continue-link data-first-label="Read {{ $first->label() }}"><x-icon name="book" /><span data-continue-label>Read {{ $first->label() }}</span></a>
                    @endif
                    @include('partials.bookmark-button', ['manga' => $manga, 'withLabel' => true])
                </div>
                <p class="faint" data-last-read hidden></p>

                <p class="source-line">
                    @if ($manga->metadata_source)
                        <a href="{{ $manga->metadata_source }}" target="_blank" rel="noopener noreferrer">Official page<span class="sr-only"> (opens in a new tab)</span></a>
                    @endif
                    @if ($manga->metadata_verification_status !== 'verified')
                        <span>Some details for this title are still being verified.</span>
                    @endif
                </p>
            </div>
        </div>
    </header>

    <div class="container detail-body">
        <section aria-labelledby="chaptersHeading">
            <div class="section-head">
                <h2 id="chaptersHeading">Chapters</h2>
                @if ($chapters->count() > 1)<span class="faint">Newest first</span>@endif
            </div>
            @if ($chapters->isNotEmpty())
                <ol class="chapter-list" reversed>
                    @foreach ($chapters as $c)
                        <li>
                            <a class="chapter-row" href="{{ route('reader', [$manga->slug, $c->displayNumber()]) }}" data-chapter-row="{{ $c->displayNumber() }}">
                                <span class="c-main">
                                    <span class="c-num">{{ $c->label() }}</span>
                                    @if ($c->title)<span class="c-title">{{ $c->title }}</span>@endif
                                </span>
                                <span class="c-side">
                                    <span class="badge badge-gold" data-last-read-badge hidden>Last read</span>
                                    @if ($c->release_date)<time datetime="{{ $c->release_date->toDateString() }}">{{ $c->release_date->format('j M Y') }}</time>@endif
                                    <span>{{ $c->page_count }} {{ Str::plural('page', $c->page_count) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="empty-state">
                    <x-icon name="book" class="empty-icon" />
                    <h3>No chapters on REED yet</h3>
                    <p>REED only shows chapters whose pages have been uploaded by the team. Bookmark this series to find it again when chapters arrive.</p>
                    @if ($manga->metadata_source)
                        <div class="form-actions"><a class="btn btn-secondary" href="{{ $manga->metadata_source }}" target="_blank" rel="noopener noreferrer"><x-icon name="external" />Read on the official site<span class="sr-only"> (opens in a new tab)</span></a></div>
                    @endif
                </div>
            @endif
        </section>

        <aside aria-labelledby="relatedHeading">
            <div class="section-head"><h2 id="relatedHeading">You might also like</h2></div>
            @if ($related->isNotEmpty())
                <ul class="related-list">
                    @foreach ($related as $r)
                        <li>
                            <a class="related-item" href="{{ route('manga.show', $r->slug) }}">
                                <span class="cover">@include('partials.cover', ['manga' => $r, 'alt' => ''])</span>
                                <span>
                                    <strong>{{ $r->title }}</strong>
                                    <span>{{ $r->genres->take(2)->pluck('name')->join(', ') }} · {{ $r->publicationLabel() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="muted">No similar titles in the catalog yet.</p>
            @endif
        </aside>
    </div>
</article>
@endsection
