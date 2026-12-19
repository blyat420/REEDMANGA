@extends('layouts.app', ['title' => 'Series not found'])

@section('content')
<div class="container page">
    <div class="empty-state">
        <x-icon name="search" class="empty-icon" />
        <h1 style="font-size: var(--fs-xl); margin-bottom: 8px">We couldn't find that series</h1>
        <p>There is no published series at “{{ $slug }}”. The link may be old, or the title isn't available on REED right now.</p>
        <div class="form-actions">
            <a class="btn btn-primary" href="{{ route('catalog') }}">Browse the catalog</a>
            <a class="btn btn-secondary" href="{{ route('catalog', ['q' => str_replace('-', ' ', $slug)]) }}">Search for “{{ str_replace('-', ' ', $slug) }}”</a>
        </div>
    </div>
</div>
@endsection
