@extends('layouts.app', ['title' => 'Help'])

@section('content')
<div class="container page">
    <div class="page-head"><div><h1>Help</h1><p>Answers to the questions readers ask most.</p></div></div>
    <div class="prose">
        <h2>Why can't I read some series?</h2>
        <p>REED lists series with information from official publisher pages. Chapters only appear when the REED team has uploaded their pages. When a series has no chapters on REED, its page links to the official site where you can read it.</p>

        <h2>Where are my bookmarks stored?</h2>
        <p>Bookmarks and reading history are kept in your browser (local storage). They work without an account, but they don't move between devices, and clearing your browser data deletes them. You can review or clear them on the <a href="{{ route('bookmarks') }}">Bookmarks</a> page.</p>

        <h2>What do I need an account for?</h2>
        <p>An account lets you post in the <a href="{{ route('community') }}">community</a>, comment, like and save posts, and set a display name and photo. <a href="{{ route('register') }}">Creating one</a> is free.</p>

        <h2>Why is my post marked "Pending review"?</h2>
        <p>When moderation is switched on, new posts are checked by a moderator before other readers can see them. You can still see your own pending posts.</p>

        <h2>Why does "Popular" not show view counts?</h2>
        <p>REED does not track how many people read each title, so it doesn't show numbers it doesn't have. The Popular page shows the editors' picks and the titles mentioned most in community posts.</p>

        <h2>Something on a series page is wrong</h2>
        @if (! empty($site['contact_email']))
            <p>Email <a href="mailto:{{ $site['contact_email'] }}">{{ $site['contact_email'] }}</a> with the series name and what should change. Each series page links to the official source its details came from.</p>
        @else
            <p>Each series page links to the official source its details came from. Details marked "still being verified" are being checked by the team.</p>
        @endif

        <h2>Keyboard shortcuts in the reader</h2>
        <p>Use <kbd>←</kbd> for the previous chapter and <kbd>→</kbd> for the next chapter.</p>
    </div>
</div>
@endsection
