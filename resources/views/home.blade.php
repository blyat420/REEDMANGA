@extends('layouts.app', ['title' => '', 'description' => $site['site_tagline']])

@section('content')
<div class="container">
    <h1 class="sr-only">{{ $site['site_name'] }}: {{ $site['site_tagline'] }}</h1>

    @if ($hero->isNotEmpty())
        <section class="hero" aria-roledescription="carousel" aria-label="Featured series" data-carousel>
            @foreach ($hero as $i => $item)
                @php $m = $item->manga; $latest = $m->latestPublishedChapter; @endphp
                <div class="hero-slide {{ $i === 0 ? 'is-active' : '' }}" role="group" aria-roledescription="slide"
                     aria-label="{{ $i + 1 }} of {{ $hero->count() }}: {{ $m->title }}" @if ($i !== 0) aria-hidden="true" inert @endif data-slide>
                    <div class="hero-art">
                        @include('partials.cover', ['manga' => $m, 'banner' => true, 'alt' => '', 'eager' => $i === 0, 'w' => 911, 'h' => 602])
                    </div>
                    <div class="hero-body">
                        <div class="hero-meta">
                            <span class="badge badge-{{ $m->publication_status }}">{{ $m->publicationLabel() }}</span>
                            @if ($m->format)<span class="badge no-dot">{{ $m->format }}</span>@endif
                        </div>
                        <h2 class="hero-title"><a href="{{ route('manga.show', $m->slug) }}">{{ $m->title }}</a></h2>
                        <p class="hero-synopsis">{{ $item->blurb ?: ($m->synopsis ?: 'A synopsis for this series has not been added yet.') }}</p>
                        @if ($m->genres->isNotEmpty())
                            <ul class="tag-list" style="margin-bottom: 20px" aria-label="Genres">
                                @foreach ($m->genres as $g)
                                    <li><a class="tag" href="{{ route('genres.show', $g->slug) }}">{{ $g->name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="hero-actions">
                            @if ($latest)
                                <a class="btn btn-primary" href="{{ route('reader', [$m->slug, $latest->displayNumber()]) }}"><x-icon name="book" />Read {{ $latest->label() }}</a>
                                <a class="btn btn-secondary" href="{{ route('manga.show', $m->slug) }}">View series</a>
                            @else
                                <a class="btn btn-primary" href="{{ route('manga.show', $m->slug) }}">View series</a>
                            @endif
                            @include('partials.bookmark-button', ['manga' => $m, 'withLabel' => true])
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($hero->count() > 1)
                <div class="hero-controls">
                    <button class="icon-btn" type="button" data-prev aria-label="Previous featured series"><x-icon name="chevron-left" /></button>
                    <div class="hero-dots">
                        @foreach ($hero as $i => $item)
                            <button class="hero-dot" type="button" data-dot="{{ $i }}" aria-label="Show {{ $item->manga->title }}" @if ($i === 0) aria-current="true" @endif><span></span></button>
                        @endforeach
                    </div>
                    <button class="icon-btn" type="button" data-next aria-label="Next featured series"><x-icon name="chevron-right" /></button>
                </div>
            @endif
        </section>
    @endif

    {{-- Filled from this browser's reading history by reed.js; stays hidden when there is none. --}}
    <section class="section" id="continueReading" hidden aria-labelledby="continueHeading">
        <div class="section-head">
            <h2 id="continueHeading">Continue reading</h2>
            <a class="more" href="{{ route('bookmarks') }}#history">Reading history</a>
        </div>
        <div class="continue-rail" data-continue-list></div>
    </section>

    @if ($picks->isNotEmpty())
        <section class="section" aria-labelledby="picksHeading">
            <div class="section-head">
                <h2 id="picksHeading">Editor's picks</h2>
                <p class="note">Chosen by the REED team, in no particular order of popularity.</p>
            </div>
            <div class="manga-grid">
                @foreach ($picks as $item)
                    @include('partials.manga-card', ['manga' => $item->manga, 'blurb' => $item->blurb])
                @endforeach
            </div>
        </section>
    @endif

    @if ($recent->isNotEmpty())
        <section class="section" aria-labelledby="recentHeading">
            <div class="section-head">
                <h2 id="recentHeading">Recently added</h2>
                <a class="more" href="{{ route('catalog', ['sort' => 'recent']) }}">See all</a>
            </div>
            <div class="manga-grid">
                @foreach ($recent as $m)
                    @include('partials.manga-card', ['manga' => $m])
                @endforeach
            </div>
        </section>
    @endif

    @if ($spotlight)
        <section class="section" aria-labelledby="spotlightHeading">
            <div class="section-head">
                <h2 id="spotlightHeading">{{ $spotlight->genre->name }} on REED</h2>
                <a class="more" href="{{ route('genres.show', $spotlight->genre->slug) }}">All {{ strtolower($spotlight->genre->name) }}</a>
            </div>
            <div class="manga-grid">
                @foreach ($spotlight->items as $m)
                    @include('partials.manga-card', ['manga' => $m])
                @endforeach
            </div>
        </section>
    @endif

    @if ($genres->isNotEmpty())
        <section class="section" aria-labelledby="genresHeading">
            <div class="section-head">
                <h2 id="genresHeading">Browse by genre</h2>
                <a class="more" href="{{ route('genres.index') }}">All genres</a>
            </div>
            <ul class="genre-cloud">
                @foreach ($genres as $g)
                    <li><a class="tag" href="{{ route('genres.show', $g->slug) }}">{{ $g->name }}<span class="tag-count">{{ $g->published_count }}</span></a></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($site['promo_active'] === '1' && $site['promo_title'])
        <section class="section promo-band" aria-labelledby="promoHeading">
            <div>
                <h2 id="promoHeading">{{ $site['promo_title'] }}</h2>
                @if ($site['promo_text'])<p>{{ $site['promo_text'] }}</p>@endif
            </div>
            @if ($site['promo_cta_label'] && $site['promo_cta_url'])
                <a class="btn btn-primary" href="{{ $site['promo_cta_url'] }}">{{ $site['promo_cta_label'] }}</a>
            @endif
        </section>
    @endif

    @if ($hero->isEmpty() && $recent->isEmpty() && $picks->isEmpty())
        <div class="empty-state" style="margin-top: 48px">
            <x-icon name="book" class="empty-icon" />
            <h2>No series published yet</h2>
            <p>The catalog is empty for now. Titles appear here as soon as an editor publishes them.</p>
        </div>
    @endif
</div>
@endsection
