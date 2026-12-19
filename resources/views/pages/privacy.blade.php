@extends('layouts.app', ['title' => 'Privacy'])

@section('content')
<div class="container page">
    <div class="page-head"><div><h1>Privacy notice</h1><p>What REED stores, where, and why. Last updated {{ \Illuminate\Support\Carbon::parse('2026-12-19')->format('j F Y') }}.</p></div></div>
    <div class="prose">
        <h2>If you create an account</h2>
        <ul>
            <li><strong>Stored on the REED server:</strong> your display name, email address, a hashed password (never the password itself), optional bio and profile photo, and the date of your last sign-in.</li>
            <li><strong>Community activity:</strong> your posts, comments, likes and saved posts.</li>
            <li>Your email is used only to sign in. It is never shown to other readers.</li>
        </ul>

        <h2>Stored only in your browser</h2>
        <ul>
            <li><strong>Bookmarks and reading history</strong> are kept in your browser's local storage. They are not sent to the server, and you can clear them on the <a href="{{ route('bookmarks') }}">Bookmarks</a> page.</li>
        </ul>

        <h2>Cookies</h2>
        <ul>
            <li>A session cookie keeps you signed in, and a security cookie protects forms against cross-site requests. REED uses no advertising or tracking cookies.</li>
        </ul>

        <h2>Third parties</h2>
        <ul>
            <li>Fonts are loaded from Google Fonts, so your browser contacts Google when you open a page.</li>
            <li>Links to official publisher pages take you to sites with their own privacy policies.</li>
        </ul>

        <h2>Deleting your data</h2>
        <p>You can delete your own posts and comments at any time. To delete your account, contact us{{ ! empty($site['contact_email']) ? ' at '.$site['contact_email'] : '' }}.</p>
    </div>
</div>
@endsection
