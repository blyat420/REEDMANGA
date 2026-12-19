@extends('admin.layout', ['title' => 'Trash', 'crumbs' => [['Manga', route('admin.manga.index')], ['Trash', null]]])

@section('content')
<div class="page-actions">
    <p>Trashed manga are hidden everywhere on the public site. Restoring brings a manga back with its chapters and images. Deleting permanently removes it, its chapters, pages and images, and can't be undone.</p>
</div>

@if ($manga->isEmpty())
    <div class="card empty"><strong>The trash is empty</strong><a class="btn btn-secondary" href="{{ route('admin.manga.index') }}">Back to manga</a></div>
@else
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th scope="col">Title</th><th scope="col">Chapters</th><th scope="col">Trashed</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($manga as $m)
                    <tr>
                        <td><strong>{{ $m->title }}</strong><div class="faint">/manga/{{ $m->slug }}</div></td>
                        <td class="mono">{{ $m->chapters_count }}</td>
                        <td class="faint nowrap">{{ $m->deleted_at->format('j M Y, H:i') }}</td>
                        <td class="actions">
                            @can('restore', $m)
                                <form class="inline-form" method="POST" action="{{ route('admin.manga.restore', $m->id) }}">
                                    @csrf
                                    <button class="btn btn-success btn-sm" type="submit"><x-icon name="restore" />Restore</button>
                                </form>
                            @endcan
                            @can('forceDelete', $m)
                                <details style="display:inline-block; text-align:left">
                                    <summary class="btn btn-danger btn-sm" style="list-style:none">Delete permanently</summary>
                                    <form method="POST" action="{{ route('admin.manga.force-delete', $m->id) }}" class="card" style="position:absolute; right: 28px; margin-top: 6px; width: 320px; z-index: 5">
                                        @csrf @method('DELETE')
                                        <label for="confirm-{{ $m->id }}" style="display:block; margin-bottom: 6px">Type <strong>{{ $m->title }}</strong> to confirm</label>
                                        <input class="input" id="confirm-{{ $m->id }}" name="confirm_title" autocomplete="off" required data-confirm-match="{{ $m->title }}">
                                        <p class="hint">Removes {{ $m->chapters_count }} {{ Str::plural('chapter', $m->chapters_count) }} and every stored image of this manga.</p>
                                        <button class="btn btn-danger" type="submit" style="margin-top: 10px" disabled data-confirm-submit>Delete forever</button>
                                    </form>
                                </details>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $manga->links() }}
@endif
@endsection
