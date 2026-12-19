@php
    $hasFilters = $filters['q'] !== '' || $filters['genre'] !== '' || $filters['status'] !== '';
    $heading = $filters['q'] !== '' ? 'Results for “'.$filters['q'].'”' : ($activeGenre ? $activeGenre->name.' manga' : 'Browse manga');
@endphp
@extends('layouts.app', ['title' => $heading])

@section('content')
<div class="container page">
    <div class="page-head">
        <div>
            <h1>{{ $heading }}</h1>
            <p>Search by title or alternative title, then narrow the list by genre and publication status.</p>
        </div>
    </div>

    @include('catalog._filters', ['action' => route('catalog'), 'filters' => $filters, 'genres' => $genres])

    @if ($manga->total() > 0)
        <div class="result-line">
            <span aria-live="polite">
                {{ $manga->total() }} {{ Str::plural('title', $manga->total()) }}
                @if ($manga->lastPage() > 1) · page {{ $manga->currentPage() }} of {{ $manga->lastPage() }} @endif
            </span>
        </div>
        <div class="manga-grid">
            @foreach ($manga as $m)
                @include('partials.manga-card', ['manga' => $m])
            @endforeach
        </div>
        {{ $manga->links() }}
    @else
        <div class="empty-state">
            <x-icon name="search" class="empty-icon" />
            @if ($hasFilters)
                <h2>No manga match these filters</h2>
                <p>
                    @if ($filters['q'] !== '')
                        Nothing matched “{{ $filters['q'] }}”. Check the spelling, try an alternative title, or remove a filter.
                    @else
                        Try removing a filter.
                    @endif
                </p>
                <div class="form-actions">
                    <a class="btn btn-primary" href="{{ route('catalog') }}">Clear filters</a>
                    <a class="btn btn-secondary" href="{{ route('genres.index') }}">Browse genres</a>
                </div>
            @else
                <h2>The catalog is empty</h2>
                <p>No series have been published yet. Check back soon.</p>
            @endif
        </div>
    @endif
</div>
@endsection
