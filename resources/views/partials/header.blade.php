@php
    $nav = [
        ['home', 'Home', ['home']],
        ['catalog', 'Browse', ['catalog']],
        ['popular', 'Popular', ['popular']],
        ['genres.index', 'Genres', ['genres.*']],
        ['community', 'Community', ['community']],
    ];
    $user = auth()->user();
@endphp
<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <button class="icon-btn nav-toggle" type="button" aria-controls="mainNav" aria-expanded="false" data-nav-toggle>
            <x-icon name="menu" class="nav-icon-open" /><x-icon name="close" class="nav-icon-close" hidden />
            <span class="sr-only">Menu</span>
        </button>

        <a href="{{ route('home') }}" class="logo" aria-label="{{ $site['site_name'] }} home">
            @if (! empty($site['logo']))
                <img src="{{ Storage::disk('public')->url($site['logo']) }}" alt="{{ $site['site_name'] }}" height="34">
            @else
                {{ $site['site_name'] }}
            @endif
        </a>

        <nav class="main-nav" id="mainNav" aria-label="Main">
            @foreach ($nav as [$route, $label, $patterns])
                <a href="{{ route($route) }}" @if (request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <form class="header-search" action="{{ route('catalog') }}" method="get" role="search">
            <label class="sr-only" for="siteSearch">Search manga by title</label>
            <input id="siteSearch" type="search" name="q" value="{{ request()->routeIs('catalog') ? request('q') : '' }}" placeholder="Search by title or alternative title" maxlength="100" autocomplete="off">
            <button type="submit" aria-label="Search"><x-icon name="search" /></button>
        </form>

        <div class="header-actions">
            <a class="icon-btn" href="{{ route('bookmarks') }}" aria-label="Bookmarks" @if (request()->routeIs('bookmarks')) aria-current="page" @endif>
                <x-icon name="bookmark" />
            </a>
            @if ($user)
                <a class="avatar-link" href="{{ route('profile') }}" aria-label="Your profile ({{ $user->name }})">
                    @if ($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="" width="40" height="40">
                    @else
                        {{ $user->initial() }}
                    @endif
                </a>
            @else
                <a class="btn btn-secondary btn-sm" href="{{ route('login') }}">Sign in</a>
            @endif
        </div>
    </div>
</header>
