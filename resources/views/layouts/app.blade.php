<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) && $title !== '' ? $title.' | ' : '' }}{{ $site['site_name'] }}</title>
    <meta name="description" content="{{ $description ?? $site['site_tagline'] }}">
    <meta name="theme-color" content="#0c0f16">
    @if (! empty($site['favicon']))
        <link rel="icon" href="{{ Storage::disk('public')->url($site['favicon']) }}">
    @else
        <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%230c0f16'/%3E%3Ctext x='16' y='23' font-family='Arial' font-weight='900' font-size='19' text-anchor='middle' fill='%23f2c33c'%3ER.%3C/text%3E%3C/svg%3E">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/reed.css') }}?v={{ filemtime(public_path('css/reed.css')) }}">
    @stack('head')
</head>
<body class="{{ $bodyClass ?? '' }}" data-api="{{ url('/api/v1') }}">
    <a class="skip-link" href="#main">Skip to content</a>

    @unless ($bare ?? false)
        @include('partials.header')
    @endunless

    <main id="main" tabindex="-1">
        @yield('content')
    </main>

    @unless ($bare ?? false)
        @include('partials.footer')
    @endunless

    <div class="toast-region" id="toasts" role="status" aria-live="polite" aria-atomic="false"
         @if (session('toast')) data-flash="{{ session('toast') }}" @endif
         @if (session('toast_error')) data-flash-error="{{ session('toast_error') }}" @endif></div>

    <script src="{{ asset('js/reed.js') }}?v={{ filemtime(public_path('js/reed.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
