{{-- Shared manga card: home, catalog, popular, genre and related lists. --}}
@php $latest = $manga->relationLoaded('latestPublishedChapter') ? $manga->latestPublishedChapter : null; @endphp
<article class="manga-card">
    <div class="cover">
        @include('partials.cover', ['manga' => $manga, 'alt' => ''])
    </div>
    @include('partials.bookmark-button', ['manga' => $manga])
    <h3 class="card-title"><a class="card-link" href="{{ route('manga.show', $manga->slug) }}">{{ $manga->title }}</a></h3>
    <div class="card-meta">
        <span class="badge badge-{{ $manga->publication_status }}">{{ $manga->publicationLabel() }}</span>
        @if ($latest)
            <span class="chapter">{{ $latest->label() }}</span>
        @endif
    </div>
    @if (! empty($blurb))
        <p class="card-blurb">{{ $blurb }}</p>
    @elseif ($manga->relationLoaded('genres') && $manga->genres->isNotEmpty())
        <p class="card-genres">{{ $manga->genres->take(3)->pluck('name')->join(', ') }}</p>
    @endif
</article>
