@extends('admin.layout', ['title' => 'Homepage content', 'crumbs' => [['Homepage content', null]]])

@php
    $notes = [
        'hero' => 'The large carousel at the top of the homepage. Manga with a banner image look best. With no active entries, the homepage shows the newest published manga that have a banner.',
        'picks' => 'A curated row of titles. Also shown on the Popular page. The short text replaces the genre line on the card.',
    ];
@endphp

@section('content')
<div class="page-actions">
    <p>Choose which manga the homepage features, and in what order. Entries for draft or trashed manga stay hidden from readers until the manga is published.</p>
    <div class="btns"><a class="btn btn-ghost" href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="external" />View the homepage<span class="sr-only"> (opens in a new tab)</span></a></div>
</div>

<div class="grid-2">
    @foreach ($sections as $key => $label)
        @php $list = $items->get($key, collect()); @endphp
        <section class="card" aria-labelledby="sec-{{ $key }}">
            <div class="card-head"><h2 id="sec-{{ $key }}">{{ $label }}</h2><span class="faint">{{ $list->where('is_active', true)->count() }} active</span></div>
            <p class="muted">{{ $notes[$key] }}</p>

            @if ($list->isEmpty())
                <div class="empty">Nothing here yet. Add a manga below.</div>
            @else
                <ol class="sortable-list" data-sortable data-section="{{ $key }}">
                    @foreach ($list as $item)
                        @php $m = $item->manga; $visible = $m && $m->isPublic(); @endphp
                        <li class="{{ $item->is_active ? '' : 'is-off' }}" data-id="{{ $item->id }}">
                            <span class="thumb {{ $key === 'hero' ? 'wide' : '' }}">@if ($m && ($key === 'hero' ? $m->bannerUrl() : $m->artUrl()))<img src="{{ $key === 'hero' ? $m->bannerUrl() : $m->artUrl() }}" alt="" loading="lazy">@else{{ $m?->initials() }}@endif</span>
                            <div class="grow">
                                <strong>{{ $m?->title ?? 'Deleted manga' }}</strong>
                                <span class="faint">
                                    @if (! $item->is_active) Switched off ·
                                    @elseif (! $visible) Hidden: manga is {{ $m?->trashed() ? 'in the trash' : 'not published' }} ·
                                    @endif
                                    @if ($key === 'hero' && $m && ! $m->banner_image) No banner ·@endif
                                    {{ $item->blurb ? Str::limit($item->blurb, 50) : 'No short text' }}
                                </span>
                            </div>
                            <span class="tools" style="display:flex; gap:4px">
                                <button class="icon-btn" type="button" data-move="-1" aria-label="Move {{ $m?->title }} up"><x-icon name="arrow-up" /></button>
                                <button class="icon-btn" type="button" data-move="1" aria-label="Move {{ $m?->title }} down"><x-icon name="arrow-down" /></button>
                                <details style="position: relative">
                                    <summary class="icon-btn" style="list-style:none" aria-label="Edit entry for {{ $m?->title }}"><x-icon name="edit" /></summary>
                                    <form class="card" method="POST" action="{{ route('admin.homepage.items.update', $item) }}" style="position:absolute; right:0; top: 38px; width: 300px; z-index: 5">
                                        @csrf @method('PATCH')
                                        <div class="field">
                                            <label for="blurb-{{ $item->id }}">Short text <span class="counter" data-counter-for="blurb-{{ $item->id }}"></span></label>
                                            <textarea class="textarea" id="blurb-{{ $item->id }}" name="blurb" maxlength="240" data-counter="240" rows="3" style="min-height: 72px">{{ $item->blurb }}</textarea>
                                        </div>
                                        <input type="hidden" name="is_active" value="0">
                                        <label class="check" style="margin-bottom: 12px"><input type="checkbox" name="is_active" value="1" @checked($item->is_active)> Show this entry</label>
                                        <button class="btn btn-primary btn-sm" type="submit">Save entry</button>
                                    </form>
                                </details>
                                <form class="inline-form" method="POST" action="{{ route('admin.homepage.items.destroy', $item) }}" data-confirm="Remove {{ $m?->title }} from {{ $label }}? The manga itself is not changed.">
                                    @csrf @method('DELETE')
                                    <button class="icon-btn danger" type="submit" aria-label="Remove {{ $m?->title }} from {{ $label }}"><x-icon name="trash" /></button>
                                </form>
                            </span>
                        </li>
                    @endforeach
                </ol>
                <form method="POST" action="{{ route('admin.homepage.items.reorder') }}" data-sort-form="{{ $key }}" hidden>
                    @csrf @method('PUT')
                    <input type="hidden" name="section" value="{{ $key }}">
                    <div class="reorder-bar" style="margin-top: 12px">
                        <span>The order has changed.</span>
                        <span class="form-actions"><button class="btn btn-ghost btn-sm" type="button" data-sort-reset>Undo</button><button class="btn btn-primary btn-sm" type="submit">Save order</button></span>
                    </div>
                </form>
            @endif

            <form method="POST" action="{{ route('admin.homepage.items.store') }}" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--line-soft)">
                @csrf
                <input type="hidden" name="section" value="{{ $key }}">
                <div class="field">
                    <label for="add-{{ $key }}">Add a manga to {{ strtolower($label) }}</label>
                    <select class="select" id="add-{{ $key }}" name="manga_id" required>
                        <option value="">Choose a manga</option>
                        @foreach ($mangaOptions as $opt)
                            @continue($list->contains('manga_id', $opt->id))
                            <option value="{{ $opt->id }}">{{ $opt->title }}{{ $opt->status !== 'published' ? ' (draft)' : '' }}{{ $key === 'hero' && ! $opt->banner_image ? ' (no banner)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="add-blurb-{{ $key }}">Short text (optional) <span class="counter" data-counter-for="add-blurb-{{ $key }}"></span></label>
                    <textarea class="textarea" id="add-blurb-{{ $key }}" name="blurb" maxlength="240" data-counter="240" rows="2" style="min-height: 64px"></textarea>
                </div>
                <button class="btn btn-secondary" type="submit"><x-icon name="plus" />Add to {{ strtolower($label) }}</button>
            </form>
        </section>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.homepage.settings') }}" class="card" style="margin-top: 16px" novalidate data-dirty-form>
    @csrf @method('PUT')
    <div class="card-head"><h2>Sections and promotion</h2></div>
    <div class="grid-2">
        <fieldset>
            <legend>Show on the homepage</legend>
            @foreach (['home_show_picks' => "Editor's picks", 'home_show_recent' => 'Recently added', 'home_show_genres' => 'Browse by genre'] as $k => $l)
                <label class="check" style="margin-bottom: 10px"><input type="checkbox" name="{{ $k }}" value="1" @checked($site[$k] === '1')> {{ $l }}</label>
            @endforeach
            <div class="field" style="margin-top: 14px">
                <label for="home_genre_spotlight">Genre spotlight row</label>
                <select class="select" id="home_genre_spotlight" name="home_genre_spotlight">
                    <option value="">No spotlight</option>
                    @foreach ($genres as $g)<option value="{{ $g->slug }}" @selected(old('home_genre_spotlight', $site['home_genre_spotlight']) === $g->slug)>{{ $g->name }}</option>@endforeach
                </select>
                <p class="hint">Shows up to six published manga from this genre.</p>
            </div>
        </fieldset>
        <fieldset>
            <legend>Promotion band</legend>
            <label class="check" style="margin-bottom: 12px"><input type="checkbox" name="promo_active" value="1" @checked($site['promo_active'] === '1')> Show the promotion band</label>
            <div class="field"><label for="promo_title">Heading</label><input class="input" id="promo_title" name="promo_title" value="{{ old('promo_title', $site['promo_title']) }}" maxlength="80"></div>
            <div class="field"><label for="promo_text">Text</label><textarea class="textarea" id="promo_text" name="promo_text" maxlength="200" rows="2" style="min-height: 64px">{{ old('promo_text', $site['promo_text']) }}</textarea>
                <p class="hint">Keep it truthful: don't announce prices, offers or features that don't exist.</p></div>
            <div class="form-row">
                <div class="field"><label for="promo_cta_label">Button label</label><input class="input" id="promo_cta_label" name="promo_cta_label" value="{{ old('promo_cta_label', $site['promo_cta_label']) }}" maxlength="40"></div>
                <div class="field"><label for="promo_cta_url">Button link</label><input class="input" id="promo_cta_url" name="promo_cta_url" value="{{ old('promo_cta_url', $site['promo_cta_url']) }}" maxlength="300" placeholder="/premium"></div>
            </div>
        </fieldset>
    </div>
    <div class="form-actions" style="justify-content: flex-end">
        <span class="dirty-note faint" data-dirty-note hidden style="margin-right:auto; color: var(--warning)">You have unsaved changes.</span>
        <button class="btn btn-secondary" type="reset" data-cancel disabled>Discard changes</button>
        <button class="btn btn-primary" type="submit" data-loading>Save homepage settings</button>
    </div>
</form>
@endsection
