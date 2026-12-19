@extends('admin.layout', ['title' => $manga->title.', '.$chapter->label(), 'crumbs' => [['Chapters', route('admin.chapters.overview')], [$manga->title, route('admin.manga.chapters.index', $manga)], [$chapter->label(), null]]])

@php
    $maxKb = \App\Support\UploadLimits::perFileKb((int) config('reed.uploads.page_max_kb'));
    $maxFiles = \App\Support\UploadLimits::filesPerRequest();
    $maxPost = \App\Support\UploadLimits::postMaxBytes();
    $pages = $chapter->pages;
@endphp

@section('content')
<div class="page-actions">
    <div class="btns">
        <span class="badge badge-{{ $chapter->status }}">{{ \App\Models\Chapter::STATUSES[$chapter->status] }}</span>
        <span class="faint">{{ $pages->count() }} {{ Str::plural('page', $pages->count()) }}</span>
    </div>
    <div class="btns">
        @if ($chapter->status === 'published' && $manga->isPublic())
            <a class="btn btn-ghost" href="{{ route('reader', [$manga->slug, $chapter->displayNumber()]) }}" target="_blank" rel="noopener"><x-icon name="external" />Open in reader<span class="sr-only"> (opens in a new tab)</span></a>
        @endif
        <form method="POST" action="{{ route('admin.chapters.publish', $chapter) }}">
            @csrf
            @if ($chapter->status === 'published')
                <button class="btn btn-secondary" type="submit">Unpublish</button>
            @else
                <button class="btn btn-primary" type="submit" @if ($pages->isEmpty()) disabled title="Upload at least one page first" @endif><x-icon name="check" />Publish chapter</button>
            @endif
        </form>
    </div>
</div>

@if ($chapter->status === 'draft' && $pages->isEmpty())
    <div class="alert alert-info"><x-icon name="info" /><div>Next step: upload the chapter's page images below. Publishing becomes available once there is at least one page.</div></div>
@elseif ($chapter->status === 'published' && $pages->isEmpty())
    <div class="alert alert-warning"><x-icon name="alert" /><div>This chapter is published but has no pages. Readers see a notice that its artwork hasn't been added yet.</div></div>
@endif

<div class="grid-main">
    <div>
        <section class="card" aria-labelledby="pagesHeading">
            <div class="card-head">
                <h2 id="pagesHeading">Pages</h2>
                <p>Shown to readers top to bottom in this order.</p>
            </div>

            <form method="POST" action="{{ route('admin.chapters.pages.store', $chapter) }}" enctype="multipart/form-data" data-page-uploader data-max-kb="{{ $maxKb }}" data-max-files="{{ $maxFiles }}" data-max-post="{{ min($maxPost, 2147483647) }}">
                @csrf
                <label class="dropzone" for="pagesInput" data-dropzone>
                    <x-icon name="upload" />
                    <strong>Drop page images here, or choose files</strong>
                    <span class="faint">JPG, PNG or WebP, up to {{ round($maxKb / 1024, 1) }} MB each. New pages go after the current ones, sorted by file name.</span>
                </label>
                <input class="sr-only" id="pagesInput" type="file" name="pages[]" accept="image/jpeg,image/png,image/webp" multiple data-pages-input>
                <div class="upload-queue" data-queue aria-live="polite"></div>
                <div class="progress" data-progress hidden><span></span></div>
                <p class="faint" data-progress-text hidden style="margin-top: 6px"></p>
                <div class="form-actions" style="margin-top: 12px" data-upload-actions hidden>
                    <button class="btn btn-primary" type="submit" data-upload-submit><x-icon name="upload" /><span data-upload-label>Upload pages</span></button>
                    <button class="btn btn-ghost" type="button" data-upload-clear>Clear selection</button>
                </div>
                <noscript><button class="btn btn-primary" type="submit" style="margin-top: 12px">Upload pages</button></noscript>
            </form>

            <hr style="border: 0; border-top: 1px solid var(--line-soft); margin: 20px 0">

            @if ($pages->isEmpty())
                <div class="empty"><strong>No pages yet</strong>Uploaded pages will appear here, where you can reorder or delete them.</div>
            @else
                <form method="POST" action="{{ route('admin.chapters.pages.reorder', $chapter) }}" data-reorder-form>
                    @csrf @method('PUT')
                    <div class="reorder-bar" data-reorder-bar hidden>
                        <span>The page order has changed.</span>
                        <span class="form-actions">
                            <button class="btn btn-ghost btn-sm" type="button" data-reorder-reset>Undo</button>
                            <button class="btn btn-primary btn-sm" type="submit">Save page order</button>
                        </span>
                    </div>
                    @foreach ($pages as $p)<input type="hidden" name="order[]" value="{{ $p->id }}">@endforeach
                </form>
                <p class="faint" style="margin-bottom: 10px">Drag pages to reorder them, or use the arrow buttons. Then select Save page order.</p>
                <ol class="page-grid" data-page-grid>
                    @foreach ($pages as $p)
                        <li class="page-card" draggable="true" data-page-id="{{ $p->id }}">
                            <a class="shot" href="{{ $p->url() }}" target="_blank" rel="noopener" draggable="false"><img src="{{ $p->url() }}" alt="Page {{ $p->page_number }}" loading="lazy" draggable="false"></a>
                            <div class="meta">
                                <span class="num">Page <span data-page-num>{{ $p->page_number }}</span></span>
                                <span class="tools">
                                    <button class="icon-btn" type="button" data-move="-1" aria-label="Move page {{ $p->page_number }} up"><x-icon name="arrow-up" /></button>
                                    <button class="icon-btn" type="button" data-move="1" aria-label="Move page {{ $p->page_number }} down"><x-icon name="arrow-down" /></button>
                                    <form class="inline-form" method="POST" action="{{ route('admin.pages.destroy', $p) }}" data-confirm="Delete page {{ $p->page_number }}? The image file is removed and later pages move up.">
                                        @csrf @method('DELETE')
                                        <button class="icon-btn danger" type="submit" aria-label="Delete page {{ $p->page_number }}"><x-icon name="trash" /></button>
                                    </form>
                                </span>
                            </div>
                            <div class="file" title="{{ $p->original_filename }}">{{ $p->original_filename ?: 'image' }}@if ($p->width) · {{ $p->width }}×{{ $p->height }}@endif</div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    <div>
        <form method="POST" action="{{ route('admin.chapters.update', $chapter) }}" novalidate data-dirty-form>
            @csrf @method('PUT')
            <section class="card" aria-labelledby="detHeading">
                <div class="card-head"><h2 id="detHeading">Chapter details</h2></div>
                @include('admin.chapters._fields')
                <div class="field @error('status') has-error @enderror">
                    <label for="ch_status">Status</label>
                    <select class="select" id="ch_status" name="status">
                        @foreach (\App\Models\Chapter::STATUSES as $k => $v)
                            <option value="{{ $k }}" @selected(old('status', $chapter->status) === $k) @if ($k === 'published' && $pages->isEmpty() && $chapter->status !== 'published') disabled @endif>{{ $v }}{{ $k === 'published' && $pages->isEmpty() ? ' (needs pages)' : '' }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="form-actions">
                    <button class="btn btn-secondary" type="reset" data-cancel disabled>Discard</button>
                    <button class="btn btn-primary" type="submit" data-loading>Save details</button>
                </div>
                <p class="dirty-note faint" data-dirty-note hidden style="margin-top: 8px; color: var(--warning)">You have unsaved changes.</p>
            </section>
        </form>

        <section class="card danger-zone" aria-labelledby="delHeading" style="margin-top: 16px">
            <div class="card-head"><h2 id="delHeading">Delete chapter</h2></div>
            <p class="muted" style="margin-bottom: 12px">Deletes {{ $chapter->label() }} and all {{ $pages->count() }} of its page images. This can't be undone.</p>
            <form method="POST" action="{{ route('admin.chapters.destroy', $chapter) }}" data-confirm="Delete {{ $chapter->label() }} and its {{ $pages->count() }} {{ Str::plural('page', $pages->count()) }} permanently?">
                @csrf @method('DELETE')
                <button class="btn btn-danger" type="submit"><x-icon name="trash" />Delete chapter</button>
            </form>
        </section>
    </div>
</div>
@endsection
