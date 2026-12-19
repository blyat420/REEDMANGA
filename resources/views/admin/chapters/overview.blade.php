@extends('admin.layout', ['title' => 'Chapters', 'crumbs' => [['Chapters', null]]])

@section('content')
<div class="page-actions">
    <p>Chapters belong to a manga. Pick a manga to add chapters, upload pages and publish them.</p>
</div>

<form class="filters" method="get">
    <div class="field grow">
        <label for="q">Find a manga</label>
        <input class="input" id="q" type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Title or alternative title">
    </div>
    <button class="btn btn-secondary" type="submit"><x-icon name="search" />Search</button>
    @if ($q !== '')<a class="btn btn-ghost" href="{{ route('admin.chapters.overview') }}">Clear</a>@endif
</form>

@if ($manga->isEmpty())
    <div class="card empty">
        @if ($q !== '')
            <strong>No manga match “{{ $q }}”</strong>
        @else
            <strong>No manga yet</strong>Chapters are added to a manga, so create one first.
            <br><a class="btn btn-primary" href="{{ route('admin.manga.create') }}">Add manga</a>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th scope="col">Manga</th><th scope="col">Chapters</th><th scope="col">Published</th><th scope="col">Latest number</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($manga as $m)
                    <tr>
                        <td>
                            <a class="title-cell" href="{{ route('admin.manga.chapters.index', $m) }}">
                                <span class="thumb">@if ($m->artUrl())<img src="{{ $m->artUrl() }}" alt="" loading="lazy">@else{{ $m->initials() }}@endif</span>
                                <span><strong>{{ $m->title }}</strong><span>{{ \App\Models\Manga::STATUSES[$m->status] }}</span></span>
                            </a>
                        </td>
                        <td class="mono">{{ $m->chapters_count }}</td>
                        <td class="mono">{{ $m->published_chapters_count }}</td>
                        <td class="mono">{{ $m->chapters_max_number !== null ? \App\Models\Chapter::formatNumber($m->chapters_max_number) : '—' }}</td>
                        <td class="actions">
                            <a class="btn btn-secondary btn-sm" href="{{ route('admin.manga.chapters.index', $m) }}">Manage chapters</a>
                            <a class="btn btn-ghost btn-sm" href="{{ route('admin.manga.chapters.create', $m) }}"><x-icon name="plus" />Add</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $manga->links() }}
@endif
@endsection
