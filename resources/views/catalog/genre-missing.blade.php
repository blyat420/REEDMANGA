@extends('layouts.app', ['title' => 'Genre not found'])

@section('content')
<div class="container page">
    <div class="empty-state">
        <x-icon name="grid" class="empty-icon" />
        <h1 style="font-size: var(--fs-xl); margin-bottom: 8px">There is no “{{ $slug }}” genre</h1>
        <p>The link may be old or mistyped. Pick one of the genres below instead.</p>
        @if ($genres->isNotEmpty())
            <ul class="genre-cloud" style="justify-content: center; margin-top: 20px">
                @foreach ($genres as $g)
                    <li><a class="tag" href="{{ route('genres.show', $g->slug) }}">{{ $g->name }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
