@php
    $me = auth()->user();
    $pending = \App\Models\CommunityPost::where('status', 'pending')->count();
    $nav = [
        ['admin.dashboard', 'Dashboard', 'dashboard', ['admin.dashboard'], true],
        null,
        ['admin.manga.index', 'Manga', 'layers', ['admin.manga.*'], true],
        ['admin.chapters.overview', 'Chapters', 'book', ['admin.chapters.*', 'admin.manga.chapters.*'], true],
        ['admin.genres.index', 'Genres', 'tag', ['admin.genres.*'], true],
        ['admin.homepage.index', 'Homepage content', 'home', ['admin.homepage.*'], true],
        'People',
        ['admin.community.index', 'Community', 'comment', ['admin.community.*'], true],
        ['admin.users.index', 'Users', 'users', ['admin.users.*'], true],
        'System',
        ['admin.settings.edit', 'Site settings', 'settings', ['admin.settings.*'], $me->isSuperAdmin()],
        ['admin.activity', 'Activity log', 'activity', ['admin.activity'], true],
        ['admin.account.edit', 'Admin account', 'user', ['admin.account.*'], true],
    ];
    $crumbs = $crumbs ?? [];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Admin' }} | {{ $site['site_name'] }} admin</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%23111722'/%3E%3Ctext x='16' y='23' font-family='Arial' font-weight='900' font-size='19' text-anchor='middle' fill='%23f2c33c'%3ER.%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<a class="skip-link" href="#content">Skip to content</a>
<div class="admin">
    <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
        <div class="sidebar-brand"><a href="{{ route('admin.dashboard') }}" class="logo">{{ $site['site_name'] }}</a><span>Admin</span></div>
        <nav class="side-nav">
            @foreach ($nav as $item)
                @if ($item === null)
                    {{-- spacer --}}
                @elseif (is_string($item))
                    <div class="side-group">{{ $item }}</div>
                @elseif ($item[4])
                    <a href="{{ route($item[0]) }}" @if (request()->routeIs(...$item[3])) aria-current="page" @endif>
                        <x-icon :name="$item[2]" />{{ $item[1] }}
                        @if ($item[0] === 'admin.community.index' && $pending > 0)
                            <span class="count" title="{{ $pending }} {{ Str::plural('post', $pending) }} waiting for review">{{ $pending }}<span class="sr-only"> pending</span></span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="sidebar-foot">
            <a href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="external" />View the public site<span class="sr-only"> (opens in a new tab)</span></a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn menu-toggle" type="button" aria-controls="sidebar" aria-expanded="false" data-menu-toggle><x-icon name="menu" /><span class="sr-only">Menu</span></button>
            <div class="topbar-title">
                @if ($crumbs)
                    <nav aria-label="Breadcrumb">
                        <ol class="crumbs">
                            <li><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                            @foreach ($crumbs as [$label, $url])
                                <li>@if ($url)<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ $label }}</span>@endif</li>
                            @endforeach
                        </ol>
                    </nav>
                @endif
                <h1>{{ $title ?? 'Admin' }}</h1>
            </div>
            <div class="topbar-user">
                <div class="who"><strong>{{ $me->name }}</strong><span>{{ $me->roleLabel() }}</span></div>
                <a class="avatar" href="{{ route('admin.account.edit') }}" aria-label="Your admin account">
                    @if ($me->avatarUrl())<img src="{{ $me->avatarUrl() }}" alt="" width="36" height="36">@else{{ $me->initial() }}@endif
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <input type="hidden" name="from" value="admin">
                    <button class="btn btn-ghost btn-sm" type="submit"><x-icon name="logout" /><span>Sign out</span></button>
                </form>
            </div>
        </header>

        <main class="content" id="content" tabindex="-1">
            @if (session('status'))
                <div class="alert alert-success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error" role="alert">
                    <x-icon name="alert" />
                    <div>
                        @if ($errors->count() === 1)
                            {{ $errors->first() }}
                        @else
                            <strong>{{ $errors->count() }} things need fixing:</strong>
                            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        @endif
                    </div>
                </div>
            @endif
            @foreach (['password'] as $bag)
                @if ($errors->getBag($bag)->any())
                    <div class="alert alert-error" role="alert"><x-icon name="alert" /><div>{{ $errors->getBag($bag)->first() }}</div></div>
                @endif
            @endforeach

            @yield('content')
        </main>
    </div>
</div>
<div class="toast-region" id="toasts" role="status" aria-live="polite"></div>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}" defer></script>
</body>
</html>
