@extends('admin.layout', ['title' => 'Chapters of '.$manga->title, 'crumbs' => [['Chapters', route('admin.chapters.overview')], [$manga->title, route('admin.manga.show', $manga)], ['Chapters', null]]])

@section('content')
<div class="page-actions">
    <p>Readers only see published chapters, and only when the manga itself is published{{ $manga->isPublic() ? '' : ' (this manga is currently not public)' }}. A chapter needs at least one page before it can be published.</p>
    <div class="btns">
        <a class="btn btn-ghost" href="{{ route('admin.manga.show', $manga) }}">Manga details</a>
        <a class="btn btn-primary" href="{{ route('admin.manga.chapters.create', $manga) }}"><x-icon name="plus" />Add chapter</a>
    </div>
</div>

@if ($chapters->isEmpty())
    <div class="card empty">
        <strong>No chapters yet</strong>Create a chapter, upload its page images, then publish it.
        <br><a class="btn btn-primary" href="{{ route('admin.manga.chapters.create', $manga) }}">Add the first chapter</a>
    </div>
@else
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th scope="col">Chapter</th><th scope="col">Pages</th><th scope="col">Status</th><th scope="col">Release date</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($chapters as $c)
                    <tr>
                        <td><a href="{{ route('admin.chapters.edit', $c) }}"><strong>{{ $c->label() }}</strong></a>@if ($c->title)<div class="faint">{{ $c->title }}</div>@endif</td>
                        <td class="mono">{{ $c->pages_count }}@if ($c->pages_count === 0 && $c->status === 'published') <span class="badge badge-hidden">No pages</span>@endif</td>
                        <td><span class="badge badge-{{ $c->status }}">{{ \App\Models\Chapter::STATUSES[$c->status] }}</span></td>
                        <td class="faint nowrap">{{ $c->release_date ? $c->release_date->format('j M Y') : 'Not set' }}</td>
                        <td class="faint nowrap">{{ $c->updated_at->diffForHumans() }}</td>
                        <td class="actions">
                            <form class="inline-form" method="POST" action="{{ route('admin.chapters.publish', $c) }}">
                                @csrf
                                @if ($c->status === 'published')
                                    <button class="btn btn-ghost btn-sm" type="submit">Unpublish</button>
                                @else
                                    <button class="btn btn-success btn-sm" type="submit" @if ($c->pages_count === 0) disabled title="Upload pages first" @endif>Publish</button>
                                @endif
                            </form>
                            <a class="icon-btn" href="{{ route('admin.chapters.edit', $c) }}" title="Edit and manage pages" aria-label="Edit {{ $c->label() }}"><x-icon name="edit" /></a>
                            @if ($c->status === 'published' && $manga->isPublic())
                                <a class="icon-btn" href="{{ route('reader', [$manga->slug, $c->displayNumber()]) }}" target="_blank" rel="noopener" title="Open in reader" aria-label="Open {{ $c->label() }} in the reader (opens in a new tab)"><x-icon name="external" /></a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $chapters->links() }}
@endif
@endsection
