@extends('layouts.app', ['title' => 'Genres'])

@section('content')
<div class="container page">
    <div class="page-head">
        <div>
            <h1>Genres</h1>
            <p>Every genre used in the REED catalog, with the number of published titles in each.</p>
        </div>
    </div>

    @if ($genres->isEmpty())
        <div class="empty-state"><h2>No genres yet</h2><p>Genres appear here once editors add them.</p></div>
    @else
        <ul class="genre-tiles">
            @foreach ($genres as $g)
                <li>
                    <a class="genre-tile {{ $g->published_count ? '' : 'is-empty' }}" href="{{ route('genres.show', $g->slug) }}">
                        <h2>{{ $g->name }} <span>{{ $g->published_count }} {{ Str::plural('title', $g->published_count) }}</span></h2>
                        @if ($g->description)<p>{{ $g->description }}</p>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
