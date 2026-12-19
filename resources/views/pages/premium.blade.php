@extends('layouts.app', ['title' => 'Premium'])

@php
    $check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
    $clock = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
@endphp

@section('content')
<div class="container page">
    <div class="page-head">
        <div>
            <h1>REED Premium</h1>
            <p>Premium plans are being planned. There is no price yet and REED does not take payments, so nothing on this page can charge you.</p>
        </div>
    </div>

    <div class="notice" role="note"><x-icon name="info" /><p><strong>Subscriptions are not open.</strong> Everything REED offers today is free with an account. The Premium features below are planned, not available.</p></div>

    <div class="plans">
        <section class="plan" aria-labelledby="planFree">
            <h2 id="planFree">Free</h2>
            <p class="plan-state">Available now</p>
            <ul>
                <li>{!! $check !!}Read every chapter published on REED</li>
                <li>{!! $check !!}Bookmarks and reading history in your browser</li>
                <li>{!! $check !!}Post, comment and save posts in the community</li>
                <li>{!! $check !!}No ads (REED shows none today)</li>
            </ul>
            @auth
                <a class="btn btn-secondary btn-block" href="{{ route('catalog') }}">Start reading</a>
            @else
                <a class="btn btn-primary btn-block" href="{{ route('register') }}">Create a free account</a>
            @endauth
        </section>

        <section class="plan" aria-labelledby="planBasic">
            <h2 id="planBasic">Premium Basic</h2>
            <p class="plan-state">Planned · price not set</p>
            <ul>
                <li>{!! $check !!}Everything in Free</li>
                <li class="is-planned">{!! $clock !!}Early access to new chapters</li>
                <li class="is-planned">{!! $clock !!}High-resolution reader</li>
            </ul>
            <button class="btn btn-secondary btn-block" type="button" disabled>Not available yet</button>
        </section>

        <section class="plan is-featured" aria-labelledby="planPlus">
            <h2 id="planPlus">REED Premium+</h2>
            <p class="plan-state">Planned · price not set</p>
            <ul>
                <li>{!! $check !!}Everything in Premium Basic</li>
                <li class="is-planned">{!! $clock !!}Bookmarks and history synced to your account</li>
                <li class="is-planned">{!! $clock !!}Offline reading</li>
            </ul>
            <button class="btn btn-secondary btn-block" type="button" disabled>Not available yet</button>
        </section>
    </div>

    <section class="section" aria-labelledby="compareHeading">
        <div class="section-head"><h2 id="compareHeading">Compare plans</h2></div>
        <div class="table-scroll">
            <table class="compare">
                <caption class="sr-only">Features per plan. Planned means the feature does not exist yet.</caption>
                <thead><tr><th scope="col">Feature</th><th scope="col">Free</th><th scope="col">Premium Basic</th><th scope="col">Premium+</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Published chapters</th><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                    <tr><th scope="row">Community posts and comments</th><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                    <tr><th scope="row">Bookmarks and history</th><td>In this browser</td><td>In this browser</td><td>Planned: synced</td></tr>
                    <tr><th scope="row">Early chapter access</th><td>No</td><td>Planned</td><td>Planned</td></tr>
                    <tr><th scope="row">High-resolution reader</th><td>No</td><td>Planned</td><td>Planned</td></tr>
                    <tr><th scope="row">Offline reading</th><td>No</td><td>No</td><td>Planned</td></tr>
                    <tr><th scope="row">Price</th><td>Free</td><td>Not set</td><td>Not set</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section prose" aria-labelledby="faqHeading">
        <h2 id="faqHeading">Questions</h2>
        <p><strong>Can I pay for Premium now?</strong> No. There is no checkout and REED does not collect payment details anywhere.</p>
        <p><strong>Will free features become paid?</strong> No decision has been made. Anything that changes will be announced on this page first.</p>
    </section>
</div>
@endsection
