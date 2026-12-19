{{-- Shared two-column auth layout. Expects $heading, $lede and a "form" section passed as $slot-like include. --}}
<div class="auth-backdrop" aria-hidden="true"></div>
<div class="auth-shell">
    <div class="auth-card">
        <div class="auth-art">
            <img src="{{ asset($art ?? 'images/auth-art.jpg') }}" alt="" width="518" height="785">
            <span class="logo" aria-hidden="true">{{ $site['site_name'] }}</span>
        </div>
        <div class="auth-form">
            <div class="auth-top">
                <a href="{{ route('home') }}"><x-icon name="arrow-left" />Back to {{ $site['site_name'] }}</a>
            </div>
            <h1>{{ $heading }}</h1>
            <p class="lede">{{ $lede }}</p>
            @include($form)
        </div>
    </div>
</div>
