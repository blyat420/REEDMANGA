@extends('admin.layout', ['title' => 'Genres', 'crumbs' => [['Genres', null]]])

@section('content')
<div class="page-actions">
    <p>Genres group manga on the public site and in its filters. A genre with no published manga stays listed on the genres page as empty.</p>
    <div class="btns"><a class="btn btn-primary" href="{{ route('admin.genres.create') }}"><x-icon name="plus" />Add genre</a></div>
</div>

<form class="filters" method="get">
    <div class="field grow"><label for="q">Search</label><input class="input" id="q" type="search" name="q" value="{{ $q }}" maxlength="60" placeholder="Name or slug"></div>
    <button class="btn btn-secondary" type="submit"><x-icon name="search" />Search</button>
    @if ($q !== '')<a class="btn btn-ghost" href="{{ route('admin.genres.index') }}">Clear</a>@endif
</form>

@if ($genres->isEmpty())
    <div class="card empty">
        @if ($q !== '')<strong>No genres match “{{ $q }}”</strong>@else<strong>No genres yet</strong>Add genres such as Action or Fantasy, then assign them to manga.<br><a class="btn btn-primary" href="{{ route('admin.genres.create') }}">Add genre</a>@endif
    </div>
@else
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th scope="col">Genre</th><th scope="col">Slug</th><th scope="col">Manga</th><th scope="col">Published</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($genres as $g)
                    <tr>
                        <td><a href="{{ route('admin.genres.show', $g) }}"><strong>{{ $g->name }}</strong></a>@if ($g->description)<div class="faint">{{ Str::limit($g->description, 80) }}</div>@endif</td>
                        <td class="faint">{{ $g->slug }}</td>
                        <td class="mono">{{ $g->manga_count }}</td>
                        <td class="mono">{{ $g->published_count }}</td>
                        <td class="actions">
                            <a class="icon-btn" href="{{ route('admin.genres.edit', $g) }}" aria-label="Edit {{ $g->name }}" title="Edit"><x-icon name="edit" /></a>
                            <a class="icon-btn" href="{{ route('admin.genres.show', $g) }}" aria-label="Manage {{ $g->name }}" title="Details and delete"><x-icon name="info" /></a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $genres->links() }}
@endif
@endsection
