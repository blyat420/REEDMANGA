{{-- Manga artwork, or a typographic placeholder when no artwork has been added. --}}
@php
    $url = ($banner ?? false) ? ($manga->bannerUrl() ?? $manga->coverUrl()) : $manga->artUrl();
    $eager = $eager ?? false;
@endphp
@if ($url)
    <img src="{{ $url }}" alt="{{ $alt ?? '' }}" @unless($eager) loading="lazy" @endunless decoding="async" width="{{ $w ?? 300 }}" height="{{ $h ?? 400 }}">
@else
    <div class="fallback-art" style="--h: {{ $manga->fallbackHue() }}" @if(isset($alt) && $alt !== '') role="img" aria-label="{{ $alt }}" @else aria-hidden="true" @endif>
        <span class="fa-initials">{{ $manga->initials() }}</span>
        <span>
            <span class="fa-title">{{ $manga->title }}</span>
            <span class="fa-note">Artwork not added yet</span>
        </span>
    </div>
@endif
