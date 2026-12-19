@php
    $editing = $manga->exists;
    $title = $editing ? 'Edit '.$manga->title : 'Add manga';
    $selectedGenres = collect(old('genres', $editing ? $manga->genres->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all();
    $crumbs = [['Manga', route('admin.manga.index')]];
    if ($editing) { $crumbs[] = [$manga->title, route('admin.manga.show', $manga)]; }
    $crumbs[] = [$editing ? 'Edit' : 'Add', null];
@endphp
@extends('admin.layout', ['title' => $title, 'crumbs' => $crumbs])

@section('content')
<form method="POST" action="{{ $editing ? route('admin.manga.update', $manga) : route('admin.manga.store') }}" enctype="multipart/form-data" novalidate data-dirty-form>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="grid-main">
        <div>
            <section class="card" aria-labelledby="basicsHeading">
                <div class="card-head"><h2 id="basicsHeading">Basics</h2></div>
                <div class="field @error('title') has-error @enderror">
                    <label for="title">Title<span class="req" aria-hidden="true">*</span></label>
                    <input class="input" id="title" name="title" value="{{ old('title', $manga->title) }}" required maxlength="200" data-slug-source @error('title') aria-invalid="true" @enderror>
                    @error('title')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('slug') has-error @enderror">
                    <label for="slug">URL slug</label>
                    <input class="input" id="slug" name="slug" value="{{ old('slug', $manga->slug) }}" maxlength="220" pattern="[a-z0-9]+(-[a-z0-9]+)*" aria-describedby="slug-hint" data-slug-target @error('slug') aria-invalid="true" @enderror>
                    <p class="hint" id="slug-hint">Used in the address: /manga/<span data-slug-preview>{{ old('slug', $manga->slug) ?: 'your-title' }}</span>. Leave empty to create it from the title.@if ($editing && $manga->isPublic()) Changing it breaks existing links to this manga.@endif</p>
                    @error('slug')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('alternative_titles') has-error @enderror @error('alternative_titles.*') has-error @enderror">
                    <label for="alternative_titles_text">Alternative titles</label>
                    <textarea class="textarea" id="alternative_titles_text" name="alternative_titles_text" rows="3" style="min-height: 80px" aria-describedby="alt-hint">{{ old('alternative_titles_text', implode("\n", $manga->alternativeTitleList())) }}</textarea>
                    <p class="hint" id="alt-hint">One per line, for example the original-language title. Search on the public site also matches these.</p>
                    @error('alternative_titles.*')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('synopsis') has-error @enderror">
                    <label for="synopsis">Synopsis <span class="counter" data-counter-for="synopsis"></span></label>
                    <textarea class="textarea" id="synopsis" name="synopsis" rows="6" maxlength="5000" data-counter="5000" aria-describedby="syn-hint">{{ old('synopsis', $manga->synopsis) }}</textarea>
                    <p class="hint" id="syn-hint">Summarise the official description. Don't paste text you don't have the right to reuse, and don't invent plot details.</p>
                    @error('synopsis')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-row">
                    <div class="field @error('author') has-error @enderror">
                        <label for="author">Story by</label>
                        <input class="input" id="author" name="author" value="{{ old('author', $manga->author) }}" maxlength="160" placeholder="Leave empty if unknown">
                        @error('author')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field @error('artist') has-error @enderror">
                        <label for="artist">Art by</label>
                        <input class="input" id="artist" name="artist" value="{{ old('artist', $manga->artist) }}" maxlength="160" placeholder="Leave empty if unknown">
                        @error('artist')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="form-row">
                    <div class="field @error('format') has-error @enderror">
                        <label for="format">Format</label>
                        <input class="input" id="format" name="format" value="{{ old('format', $manga->format) }}" maxlength="60" list="formatList" placeholder="Manga, Webtoon, Manhwa…">
                        <datalist id="formatList"><option value="Manga"><option value="Webtoon"><option value="Manhwa"><option value="Manhua"><option value="Web novel adaptation"></datalist>
                        @error('format')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field @error('release_year') has-error @enderror">
                        <label for="release_year">First published (year)</label>
                        <input class="input" id="release_year" name="release_year" type="number" inputmode="numeric" min="1900" max="{{ now()->year + 1 }}" value="{{ old('release_year', $manga->release_year) }}" placeholder="Leave empty if unknown">
                        @error('release_year')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <fieldset class="field @error('genres') has-error @enderror">
                    <legend>Genres</legend>
                    @if ($genres->isEmpty())
                        <p class="faint">No genres exist yet. <a class="link" href="{{ route('admin.genres.create') }}">Create a genre</a> first.</p>
                    @else
                        <div class="check-grid">
                            @foreach ($genres as $g)
                                <label class="check"><input type="checkbox" name="genres[]" value="{{ $g->id }}" @checked(in_array($g->id, $selectedGenres, true))> {{ $g->name }}</label>
                            @endforeach
                        </div>
                    @endif
                    @error('genres')<p class="field-error">{{ $message }}</p>@enderror
                    @error('genres.*')<p class="field-error">{{ $message }}</p>@enderror
                </fieldset>
            </section>

            <section class="card" aria-labelledby="artHeading">
                <div class="card-head"><h2 id="artHeading">Artwork</h2><p>JPG, PNG or WebP. Only upload artwork you have the right to use.</p></div>
                @foreach ([['cover', 'Cover (portrait, about 3:4)', config('reed.uploads.cover_max_kb'), $manga->coverUrl(), ''], ['banner', 'Banner (landscape, about 3:2)', config('reed.uploads.banner_max_kb'), $manga->bannerUrl(), 'wide']] as [$field, $label, $maxKb, $current, $shape])
                    <div class="field @error($field) has-error @enderror">
                        <span class="label" id="{{ $field }}-label">{{ $label }}</span>
                        <div class="image-field">
                            <div class="image-preview {{ $shape }}" data-preview-for="{{ $field }}" data-empty-text="No {{ $field }}">
                                @if ($current)<img src="{{ $current }}" alt="Current {{ $field }}">@else No {{ $field }} @endif
                            </div>
                            <div class="controls">
                                <input class="input" type="file" id="{{ $field }}" name="{{ $field }}" accept="image/jpeg,image/png,image/webp" aria-labelledby="{{ $field }}-label" aria-describedby="{{ $field }}-hint" data-image-input data-max-kb="{{ $maxKb }}">
                                <p class="hint" id="{{ $field }}-hint">Up to {{ $maxKb / 1024 }} MB. {{ $current ? 'Choosing a file replaces the current image when you save.' : '' }}</p>
                                <p class="field-error" data-image-error hidden></p>
                                @error($field)<p class="field-error">{{ $message }}</p>@enderror
                                @if ($current)
                                    <label class="check" style="margin-top: 10px"><input type="checkbox" name="remove_{{ $field }}" value="1" @checked(old('remove_'.$field))> Remove the current {{ $field }}</label>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
                @if ($editing && ! $manga->cover_image && $manga->banner_image)
                    <p class="faint">Without a cover, cards on the public site crop the banner.</p>
                @endif
            </section>
        </div>

        <div>
            <section class="card" aria-labelledby="pubHeading">
                <div class="card-head"><h2 id="pubHeading">Publishing</h2></div>
                <fieldset class="field @error('status') has-error @enderror">
                    <legend>Visibility</legend>
                    <label class="check" style="margin-bottom: 8px"><input type="radio" name="status" value="draft" @checked(old('status', $manga->status) === 'draft')> <span>Draft<small>Only visible in the admin.</small></span></label>
                    <label class="check"><input type="radio" name="status" value="published" @checked(old('status', $manga->status) === 'published')> <span>Published<small>Listed on the public site{{ $manga->published_at ? ' (first published '.$manga->published_at->format('j M Y').')' : '' }}.</small></span></label>
                    @error('status')<p class="field-error">{{ $message }}</p>@enderror
                </fieldset>
                <div class="field @error('publication_status') has-error @enderror">
                    <label for="publication_status">Publication status</label>
                    <select class="select" id="publication_status" name="publication_status" aria-describedby="ps-hint">
                        @foreach (\App\Models\Manga::PUBLICATION_STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('publication_status', $manga->publication_status) === $k)>{{ $v }}</option>@endforeach
                    </select>
                    <p class="hint" id="ps-hint">The series' status at its publisher. Use Unknown if you can't confirm it.</p>
                    @error('publication_status')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </section>

            <section class="card" id="metadata" aria-labelledby="metaHeading">
                <div class="card-head"><h2 id="metaHeading">Source and verification</h2></div>
                <div class="field @error('metadata_source') has-error @enderror">
                    <label for="metadata_source">Official source link</label>
                    <input class="input" id="metadata_source" name="metadata_source" type="url" value="{{ old('metadata_source', $manga->metadata_source) }}" maxlength="500" placeholder="https://">
                    <p class="hint">The publisher page these details come from. Shown on the public page as "Official page".</p>
                    @error('metadata_source')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('metadata_verification_status') has-error @enderror">
                    <label for="metadata_verification_status">Details checked</label>
                    <select class="select" id="metadata_verification_status" name="metadata_verification_status">
                        @foreach (\App\Models\Manga::VERIFICATION_STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('metadata_verification_status', $manga->metadata_verification_status) === $k)>{{ $v }}</option>@endforeach
                    </select>
                    @error('metadata_verification_status')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('metadata_notes') has-error @enderror">
                    <label for="metadata_notes">Internal notes</label>
                    <textarea class="textarea" id="metadata_notes" name="metadata_notes" rows="4" maxlength="2000" placeholder="What still needs checking, and where the information came from">{{ old('metadata_notes', $manga->metadata_notes) }}</textarea>
                    <p class="hint">Only visible in the admin.</p>
                    @error('metadata_notes')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </section>
        </div>
    </div>

    <div class="form-footer">
        <span class="dirty-note" data-dirty-note hidden>You have unsaved changes.</span>
        <a class="btn btn-ghost" href="{{ $editing ? route('admin.manga.show', $manga) : route('admin.manga.index') }}">Back</a>
        <button class="btn btn-secondary" type="reset" data-cancel disabled>Discard changes</button>
        <button class="btn btn-primary" type="submit" data-loading>{{ $editing ? 'Save changes' : 'Create manga' }}</button>
    </div>
</form>
@endsection
