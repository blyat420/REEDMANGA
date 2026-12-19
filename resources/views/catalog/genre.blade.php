@extends('layouts.app', ['title' => $genre->name, 'description' => $genre->description ?: $genre->name.' manga on REED'])

@section('content')
<div class="container page">
    <nav class="faint" aria-label="Breadcrumb" style="margin-bottom: 12px"><a class="text-link" href="{{ route('genres.index') }}">Genres</a> / <span aria-current="page">{{ $genre->name }}</span></nav>
    <div class="page-head">
        <div>
            <h1>{{ $genre->name }}</h1>
            @if ($genre->description)<p>{{ $genre->description }}</p>@endif
        </div>
    </div>

    @include('catalog._filters', ['action' => route('genres.show', $genre->slug), 'filters' => $filters, 'showGenre' => false])

    @if ($manga->total() > 0)
        <div class="result-line"><span aria-live="polite">{{ $manga->total() }} {{ Str::plural('title', $manga->total()) }} in {{ $genre->name }}</span></div>
        <div class="manga-grid">
            @foreach ($manga as $m)
                @include('partials.manga-card', ['manga' => $m])
            @endforeach
        </div>
        {{ $manga->links() }}
    @else
        <div class="empty-state">
            <x-icon name="grid" class="empty-icon" />
            @if ($filters['q'] !== '' || $filters['status'] !== '')
                <h2>No {{ strtolower($genre->name) }} titles match these filters</h2>
                <p>Remove a filter to see every {{ strtolower($genre->name) }} title.</p>
                <div class="form-actions"><a class="btn btn-primary" href="{{ route('genres.show', $genre->slug) }}">Clear filters</a></div>
            @else
                <h2>No {{ strtolower($genre->name) }} titles yet</h2>
                <p>Nothing in this genre has been published on REED so far.</p>
                <div class="form-actions"><a class="btn btn-primary" href="{{ route('genres.index') }}">See other genres</a></div>
            @endif
        </div>
    @endif
</div>
@endsection
