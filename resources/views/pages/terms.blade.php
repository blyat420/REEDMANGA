@extends('layouts.app', ['title' => 'Terms'])

@section('content')
<div class="container page">
    <div class="page-head"><div><h1>Terms of use</h1><p>The short version of how REED may be used. Last updated {{ \Illuminate\Support\Carbon::parse('2026-12-19')->format('j F Y') }}.</p></div></div>
    <div class="prose">
        <h2>The service</h2>
        <p>{{ $site['site_name'] }} is a manga and webtoon discovery site. It is a personal project, provided as it is, without guarantees of availability.</p>

        <h2>Content and rights</h2>
        <ul>
            <li>Series titles, character names, synopses' source material and artwork belong to their creators and publishers.</li>
            <li>REED only publishes chapter pages that the team has the right to show. If you hold rights to something on REED and want it removed, contact us{{ ! empty($site['contact_email']) ? ' at '.$site['contact_email'] : '' }}.</li>
            <li>Series information links to the official source it came from.</li>
        </ul>

        <h2>Your account</h2>
        <ul>
            <li>Keep your password to yourself. You're responsible for what is posted from your account.</li>
            <li>An administrator can deactivate an account that breaks these terms.</li>
        </ul>

        <h2>Community rules</h2>
        <ul>
            <li>Be respectful. No harassment, hate speech or threats.</li>
            <li>No spoilers without a warning in the first line.</li>
            <li>No links to unauthorised scan sites, piracy or malware.</li>
            <li>Moderators may hide or delete posts and comments that break these rules.</li>
        </ul>

        <h2>Payments</h2>
        <p>REED does not sell anything and does not collect payment details. See <a href="{{ route('premium') }}">Premium</a> for planned features.</p>
    </div>
</div>
@endsection
