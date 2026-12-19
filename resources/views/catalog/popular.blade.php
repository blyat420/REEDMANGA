@extends('layouts.app', ['title' => 'Popular'])

@section('content')
<div class="container page">
    <div class="page-head">
        <div>
            <h1>Popular on REED</h1>
            <p>REED doesn't count views or reads, so this page doesn't invent a ranking. It shows the editors' current picks, and the titles people talk about most in the community.</p>
        </div>
    </div>

    <section aria-labelledby="picksHeading">
        <div class="section-head">
            <h2 id="picksHeading">Editor's picks</h2>
            <p class="note">Curated by the REED team.</p>
        </div>
        @if ($picks->isNotEmpty())
            <div class="manga-grid">
                @foreach ($picks as $item)
                    @include('partials.manga-card', ['manga' => $item->manga, 'blurb' => $item->blurb])
                @endforeach
            </div>
        @else
            <div class="empty-state"><h3>No picks right now</h3><p>The editors haven't chosen any titles yet.</p>
                <div class="form-actions"><a class="btn btn-primary" href="{{ route('catalog') }}">Browse the catalog</a></div></div>
        @endif
    </section>

    <section class="section" aria-labelledby="discussedHeading">
        <div class="section-head">
            <h2 id="discussedHeading">Most discussed</h2>
            <p class="note">Ranked by the number of community posts about each title.</p>
        </div>
        @if ($discussed->isNotEmpty())
            <div class="manga-grid">
                @foreach ($discussed as $m)
                    @include('partials.manga-card', ['manga' => $m, 'blurb' => $m->discussion_count.' community '.Str::plural('post', $m->discussion_count)])
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <x-icon name="comment" class="empty-icon" />
                <h3>No discussions yet</h3>
                <p>When readers mention a title in a community post, it shows up here.</p>
                <div class="form-actions"><a class="btn btn-primary" href="{{ route('community') }}">Start a discussion</a></div>
            </div>
        @endif
    </section>
</div>
@endsection
