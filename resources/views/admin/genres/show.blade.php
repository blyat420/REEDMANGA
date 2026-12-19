@extends('admin.layout', ['title' => $genre->name, 'crumbs' => [['Genres', route('admin.genres.index')], [$genre->name, null]]])

@section('content')
<div class="page-actions">
    <p>{{ $genre->description ?: 'No description.' }}</p>
    <div class="btns">
        <a class="btn btn-ghost" href="{{ route('genres.show', $genre->slug) }}" target="_blank" rel="noopener"><x-icon name="external" />View on site<span class="sr-only"> (opens in a new tab)</span></a>
        <a class="btn btn-primary" href="{{ route('admin.genres.edit', $genre) }}"><x-icon name="edit" />Edit</a>
    </div>
</div>

<div class="grid-main">
    <section class="card" aria-labelledby="mHeading">
        <div class="card-head"><h2 id="mHeading">Manga in this genre ({{ $manga->count() }})</h2></div>
        @if ($manga->isEmpty())
            <div class="empty">No manga use this genre yet. Assign it on a manga's edit screen.</div>
        @else
            <ul class="list-plain">
                @foreach ($manga as $m)
                    <li>
                        @if ($m->trashed())<span>{{ $m->title }}</span>@else<a href="{{ route('admin.manga.show', $m->id) }}">{{ $m->title }}</a>@endif
                        <span class="badge badge-{{ $m->trashed() ? 'trashed' : $m->status }}">{{ $m->trashed() ? 'In trash' : \App\Models\Manga::STATUSES[$m->status] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card danger-zone" aria-labelledby="dHeading">
        <div class="card-head"><h2 id="dHeading">Delete genre</h2></div>
        <form method="POST" action="{{ route('admin.genres.destroy', $genre) }}" data-confirm="Delete the genre “{{ $genre->name }}”?">
            @csrf @method('DELETE')
            @if ($manga->isNotEmpty())
                <p class="muted" style="margin-bottom: 10px">{{ $manga->count() }} {{ Str::plural('manga', $manga->count()) }} use this genre. Deleting removes it from them; the manga themselves are not changed.</p>
                <label class="check" style="margin-bottom: 12px"><input type="checkbox" name="confirm_detach" value="1" required> Remove it from {{ $manga->count() }} {{ Str::plural('manga', $manga->count()) }} and delete it</label>
            @else
                <p class="muted" style="margin-bottom: 12px">No manga use this genre, so it can be deleted safely.</p>
            @endif
            <button class="btn btn-danger" type="submit"><x-icon name="trash" />Delete genre</button>
        </form>
    </section>
</div>
@endsection
