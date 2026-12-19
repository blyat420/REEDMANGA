@extends('layouts.app', ['title' => $heading])

@section('content')
<div class="container page">
    <div class="empty-state">
        <x-icon name="{{ $icon ?? 'info' }}" class="empty-icon" />
        <h1 style="font-size: var(--fs-xl); margin-bottom: 8px">{{ $heading }}</h1>
        <p>{{ $message }}</p>
        <div class="form-actions">
            <a class="btn btn-primary" href="{{ route('home') }}">Go to the home page</a>
            <a class="btn btn-secondary" href="{{ route('catalog') }}">Browse manga</a>
        </div>
    </div>
</div>
@endsection
