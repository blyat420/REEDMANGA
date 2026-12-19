@extends('admin.layout', ['title' => 'Add a chapter to '.$manga->title, 'crumbs' => [['Chapters', route('admin.chapters.overview')], [$manga->title, route('admin.manga.chapters.index', $manga)], ['Add chapter', null]]])

@section('content')
<form method="POST" action="{{ route('admin.manga.chapters.store', $manga) }}" novalidate data-dirty-form style="max-width: 760px">
    @csrf
    <input type="hidden" name="status" value="draft">
    <section class="card">
        <div class="card-head"><h2>Chapter details</h2><p>Saved as a draft. You'll upload pages on the next screen.</p></div>
        @include('admin.chapters._fields')
    </section>
    <div class="form-footer">
        <span class="dirty-note" data-dirty-note hidden>You have unsaved changes.</span>
        <a class="btn btn-ghost" href="{{ route('admin.manga.chapters.index', $manga) }}">Back</a>
        <button class="btn btn-secondary" type="reset" data-cancel disabled>Discard changes</button>
        <button class="btn btn-primary" type="submit" data-loading>Create chapter and add pages</button>
    </div>
</form>
@endsection
