@php $editing = $genre->exists; @endphp
@extends('admin.layout', ['title' => $editing ? 'Edit '.$genre->name : 'Add genre', 'crumbs' => [['Genres', route('admin.genres.index')], [$editing ? $genre->name : 'Add', null]]])

@section('content')
<form method="POST" action="{{ $editing ? route('admin.genres.update', $genre) : route('admin.genres.store') }}" novalidate data-dirty-form style="max-width: 680px">
    @csrf
    @if ($editing) @method('PUT') @endif
    <section class="card">
        <div class="field @error('name') has-error @enderror">
            <label for="name">Name<span class="req" aria-hidden="true">*</span></label>
            <input class="input" id="name" name="name" value="{{ old('name', $genre->name) }}" required maxlength="60" data-slug-source>
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field @error('slug') has-error @enderror">
            <label for="slug">URL slug</label>
            <input class="input" id="slug" name="slug" value="{{ old('slug', $genre->slug) }}" maxlength="80" aria-describedby="slug-hint" data-slug-target>
            <p class="hint" id="slug-hint">Used in /genres/<span data-slug-preview>{{ old('slug', $genre->slug) ?: 'name' }}</span>. Leave empty to create it from the name.</p>
            @error('slug')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field @error('description') has-error @enderror">
            <label for="description">Description <span class="counter" data-counter-for="description"></span></label>
            <textarea class="textarea" id="description" name="description" maxlength="1000" data-counter="1000" rows="3">{{ old('description', $genre->description) }}</textarea>
            <p class="hint">Shown at the top of the genre page.</p>
            @error('description')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </section>
    <div class="form-footer">
        <span class="dirty-note" data-dirty-note hidden>You have unsaved changes.</span>
        <a class="btn btn-ghost" href="{{ route('admin.genres.index') }}">Back</a>
        <button class="btn btn-secondary" type="reset" data-cancel disabled>Discard changes</button>
        <button class="btn btn-primary" type="submit" data-loading>{{ $editing ? 'Save changes' : 'Create genre' }}</button>
    </div>
</form>
@endsection
