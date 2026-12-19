{{-- Catalog filter bar. Works as a plain GET form; reed.js submits it when a select changes. --}}
@php $showGenre = $showGenre ?? true; @endphp
<form class="filter-bar" method="get" action="{{ $action }}" data-filter-form aria-label="Filter manga">
    <div class="field field-search">
        <label for="f-q">Search</label>
        <input class="input" id="f-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Title or alternative title">
    </div>
    @if ($showGenre)
        <div class="field">
            <label for="f-genre">Genre</label>
            <select class="select" id="f-genre" name="genre">
                <option value="">All genres</option>
                @foreach ($genres as $g)
                    <option value="{{ $g->slug }}" @selected($filters['genre'] === $g->slug)>{{ $g->name }} ({{ $g->published_count }})</option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="field">
        <label for="f-status">Status</label>
        <select class="select" id="f-status" name="status">
            <option value="">Any status</option>
            @foreach (\App\Models\Manga::PUBLICATION_STATUSES as $value => $label)
                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field field-sort">
        <label for="f-sort">Sort by</label>
        <select class="select" id="f-sort" name="sort">
            @foreach (\App\Support\CatalogQuery::SORTS as $value => $label)
                <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-actions">
        <button class="btn btn-primary" type="submit">Apply</button>
        @if ($filters['q'] !== '' || ($showGenre && $filters['genre'] !== '') || $filters['status'] !== '' || $filters['sort'] !== 'title')
            <a class="btn btn-ghost" href="{{ $action }}">Clear filters</a>
        @endif
    </div>
</form>
