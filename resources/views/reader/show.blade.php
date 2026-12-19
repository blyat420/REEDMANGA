@extends('layouts.app', ['title' => $chapter->label().' | '.$manga->title, 'bodyClass' => 'reader-body', 'bare' => true, 'description' => 'Read '.$chapter->label().' of '.$manga->title.' on REED'])

@section('content')
<div data-reader data-manga="{{ $manga->slug }}" data-manga-title="{{ $manga->title }}"
     data-chapter="{{ $chapter->displayNumber() }}" data-chapter-label="{{ $chapter->label() }}"
     @if ($prev) data-prev-url="{{ route('reader', [$manga->slug, $prev->displayNumber()]) }}" @endif
     @if ($next) data-next-url="{{ route('reader', [$manga->slug, $next->displayNumber()]) }}" @endif>

    <div class="reader-bar">
        <div class="container reader-bar-inner">
            <a class="back" href="{{ route('manga.show', $manga->slug) }}"><x-icon name="arrow-left" /><span>{{ $manga->title }}</span><span class="sr-only"> (back to series)</span></a>
            <div class="reader-title">
                <h1>{{ $chapter->label() }}@if ($chapter->title)<span class="chapter-name">: {{ $chapter->title }}</span>@endif</h1>
                <p>{{ $manga->title }}</p>
            </div>
            <nav class="reader-nav" aria-label="Chapter navigation">
                @if ($prev)
                    <a class="btn btn-secondary btn-sm" href="{{ route('reader', [$manga->slug, $prev->displayNumber()]) }}" rel="prev" aria-label="Previous chapter: {{ $prev->label() }}"><x-icon name="chevron-left" /><span class="nav-label">Previous</span></a>
                @else
                    <span class="btn btn-secondary btn-sm" aria-disabled="true" title="This is the first chapter on REED"><x-icon name="chevron-left" /><span class="nav-label">Previous</span></span>
                @endif
                @if ($chapters->count() > 1)
                    <label class="sr-only" for="chapterSelect">Jump to chapter</label>
                    <select class="select" id="chapterSelect" data-chapter-select>
                        @foreach ($chapters->sortByDesc('number') as $c)
                            <option value="{{ route('reader', [$manga->slug, $c->displayNumber()]) }}" @selected($c->id === $chapter->id)>{{ $c->label() }}</option>
                        @endforeach
                    </select>
                @endif
                @if ($next)
                    <a class="btn btn-primary btn-sm" href="{{ route('reader', [$manga->slug, $next->displayNumber()]) }}" rel="next" aria-label="Next chapter: {{ $next->label() }}"><span class="nav-label">Next</span><x-icon name="chevron-right" /></a>
                @else
                    <span class="btn btn-secondary btn-sm" aria-disabled="true" title="This is the latest chapter on REED"><span class="nav-label">Next</span><x-icon name="chevron-right" /></span>
                @endif
            </nav>
        </div>
        <div class="reader-progress" role="progressbar" aria-label="Reading progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-progress><span></span></div>
    </div>

    @if ($chapter->pages->isNotEmpty())
        <div class="reader-strip" data-strip>
            @foreach ($chapter->pages as $i => $page)
                <figure class="reader-page" data-page="{{ $page->page_number }}" style="margin: 0 0 2px">
                    <img src="{{ $page->url() }}" alt="{{ $manga->title }}, {{ $chapter->label() }}, page {{ $page->page_number }} of {{ $chapter->pages->count() }}"
                         @if ($page->width && $page->height) width="{{ $page->width }}" height="{{ $page->height }}" @endif
                         {{ $i < 2 ? 'fetchpriority=high' : 'loading=lazy' }} decoding="async">
                    <figcaption class="page-status" data-page-status>Loading page {{ $page->page_number }}…</figcaption>
                </figure>
            @endforeach
        </div>
        <div class="page-counter" aria-hidden="true" data-page-counter>Page 1 of {{ $chapter->pages->count() }}</div>
    @else
        <div class="container" style="padding-top: 48px">
            <div class="empty-state">
                <x-icon name="image" class="empty-icon" />
                <h2>This chapter's artwork hasn't been added yet</h2>
                <p>The chapter is listed, but its pages are not on REED at the moment. Try another chapter or come back later.</p>
            </div>
        </div>
    @endif

    <section class="reader-end" aria-labelledby="endHeading">
        @if ($next)
            <h2 id="endHeading">End of {{ $chapter->label() }}</h2>
            <p>Up next: {{ $next->label() }}{{ $next->title ? ', '.$next->title : '' }}.</p>
            <div class="form-actions">
                <a class="btn btn-primary" href="{{ route('reader', [$manga->slug, $next->displayNumber()]) }}">Read {{ $next->label() }}</a>
                <a class="btn btn-secondary" href="{{ route('manga.show', $manga->slug) }}">Back to series</a>
            </div>
        @else
            <h2 id="endHeading">You're caught up</h2>
            <p>This is the latest chapter of {{ $manga->title }} on REED. Bookmark the series to find it again when the next one is published.</p>
            <div class="form-actions">
                @include('partials.bookmark-button', ['manga' => $manga, 'withLabel' => true])
                <a class="btn btn-secondary" href="{{ route('manga.show', $manga->slug) }}">Back to series</a>
            </div>
        @endif
        <p class="kbd-hint">Keyboard: <kbd>←</kbd> previous chapter, <kbd>→</kbd> next chapter.</p>
    </section>
    <div style="height: 48px"></div>
</div>
@endsection
