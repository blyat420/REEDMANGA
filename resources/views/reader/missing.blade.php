@extends('layouts.app', ['title' => 'Chapter not found | '.$manga->title])

@section('content')
<div class="container page">
    <div class="empty-state">
        <x-icon name="book" class="empty-icon" />
        <h1 style="font-size: var(--fs-xl); margin-bottom: 8px">Chapter {{ \App\Models\Chapter::formatNumber($number) }} isn't available</h1>
        <p>{{ $manga->title }} has no published chapter with that number on REED. It may not be uploaded yet, or it was unpublished.</p>
        <div class="form-actions">
            @if ($chapters->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('reader', [$manga->slug, $chapters->first()->displayNumber()]) }}">Start from {{ $chapters->first()->label() }}</a>
            @endif
            <a class="btn btn-secondary" href="{{ route('manga.show', $manga->slug) }}">See all chapters</a>
        </div>
    </div>
</div>
@endsection
