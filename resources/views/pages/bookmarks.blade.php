@extends('layouts.app', ['title' => 'Bookmarks and history'])

@section('content')
<div class="container page" data-bookmarks-page>
    <div class="page-head">
        <div>
            <h1>Bookmarks</h1>
            <p>Series you bookmark and chapters you read are saved in this browser only. They don't sync between devices, and clearing your browser data removes them.</p>
        </div>
    </div>

    <section aria-labelledby="bmHeading" aria-busy="true" data-bm-section>
        <h2 class="sr-only" id="bmHeading">Bookmarked series</h2>
        <div class="manga-grid" data-bm-grid>
            @for ($i = 0; $i < 4; $i++)
                <div class="manga-card skeleton-card" aria-hidden="true"><div class="cover skeleton"></div><div class="skeleton skeleton-line" style="width:80%"></div><div class="skeleton skeleton-line" style="width:50%"></div></div>
            @endfor
        </div>
        <div class="empty-state" data-bm-empty hidden>
            <x-icon name="bookmark" class="empty-icon" />
            <h3>No bookmarks yet</h3>
            <p>Use the bookmark button on any series to keep it here.</p>
            <div class="form-actions"><a class="btn btn-primary" href="{{ route('catalog') }}">Browse manga</a></div>
        </div>
        <div class="empty-state" data-bm-error hidden>
            <x-icon name="alert" class="empty-icon" />
            <h3>Your bookmarks couldn't be loaded</h3>
            <p>The catalog didn't respond. Your bookmarks are still saved in this browser.</p>
            <div class="form-actions"><button class="btn btn-primary" type="button" data-bm-retry><x-icon name="refresh" />Try again</button></div>
        </div>
        <p class="faint" data-bm-missing hidden style="margin-top: 16px"></p>
    </section>

    <section class="section" id="history" aria-labelledby="historyHeading">
        <div class="section-head">
            <h2 id="historyHeading">Reading history</h2>
            <button class="btn btn-ghost btn-sm" type="button" data-history-clear hidden>Clear history</button>
        </div>
        <div class="continue-rail" data-history-list></div>
        <p class="muted" data-history-empty hidden>Chapters you open in the reader will be listed here.</p>
    </section>
</div>
@endsection
