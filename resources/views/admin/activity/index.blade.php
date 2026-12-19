@extends('admin.layout', ['title' => 'Activity log', 'crumbs' => [['Activity log', null]]])

@section('content')
<div class="page-actions">
    <p>A record of changes made in the admin: who did what, and when. Passwords and other secrets are never logged.</p>
</div>

<nav class="tabs" aria-label="Filter by area">
    <a href="{{ route('admin.activity') }}" @if ($area === '') aria-current="page" @endif>All</a>
    @foreach ($areas as $k => $v)
        <a href="{{ route('admin.activity', ['area' => $k]) }}" @if ($area === $k) aria-current="page" @endif>{{ $v }}</a>
    @endforeach
</nav>

@if ($logs->isEmpty())
    <div class="card empty"><strong>Nothing logged yet</strong>Changes to manga, chapters, genres, the homepage, users and settings are recorded here.</div>
@else
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">What</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td class="nowrap"><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('j M Y, H:i') }}</time><div class="faint">{{ $log->created_at->diffForHumans() }}</div></td>
                        <td>{{ $log->user?->name ?? 'System or deleted user' }}</td>
                        <td>{{ $log->description }}</td>
                        <td><code class="faint">{{ $log->action }}</code></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endif
@endsection
