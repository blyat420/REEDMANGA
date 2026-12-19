{{-- Bookmark toggle. State lives in this browser (localStorage) and is synced by reed.js. --}}
@php $withLabel = $withLabel ?? false; @endphp
<button type="button"
        class="{{ $withLabel ? 'btn btn-secondary' : 'icon-btn' }} bookmark-btn {{ $class ?? '' }}"
        data-bookmark="{{ $manga->slug }}" data-title="{{ $manga->title }}"
        aria-pressed="false"
        @unless($withLabel) aria-label="Bookmark {{ $manga->title }}" @endunless>
    <x-icon name="bookmark" class="bm-off" /><x-icon name="bookmark-fill" class="bm-on" />
    @if ($withLabel)<span class="bm-label-off">Bookmark</span><span class="bm-label-on">Bookmarked</span>@endif
</button>
