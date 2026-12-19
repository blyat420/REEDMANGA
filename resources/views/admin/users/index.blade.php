@extends('admin.layout', ['title' => 'Users', 'crumbs' => [['Users', null]]])

@section('content')
<div class="page-actions">
    <p>Reader and staff accounts. @if (auth()->user()->isSuperAdmin()) You can change roles and deactivate accounts. @else Admins can deactivate reader accounts; only a super admin can change roles or staff accounts. @endif Staff accounts are created with <code>php artisan reed:create-admin</code>.</p>
</div>

<form class="filters" method="get" data-autosubmit>
    <div class="field grow"><label for="q">Search</label><input class="input" id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Name or email"></div>
    <div class="field">
        <label for="role">Role</label>
        <select class="select" id="role" name="role"><option value="">Any</option>@foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(($filters['role'] ?? '') === $k)>{{ $v }}</option>@endforeach</select>
    </div>
    <div class="field">
        <label for="state">Account</label>
        <select class="select" id="state" name="state"><option value="">Any</option><option value="active" @selected(($filters['state'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['state'] ?? '') === 'inactive')>Deactivated</option></select>
    </div>
    <button class="btn btn-secondary" type="submit"><x-icon name="search" />Filter</button>
    @if (array_filter($filters))<a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Clear</a>@endif
</form>

@if ($users->isEmpty())
    <div class="card empty"><strong>No accounts match</strong>Try a different search.</div>
@else
    <p class="result-meta">{{ $users->total() }} {{ Str::plural('account', $users->total()) }}</p>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Account</th><th scope="col">Posts</th><th scope="col">Last sign-in</th><th scope="col">Joined</th></tr></thead>
            <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td>
                            <a class="title-cell" href="{{ route('admin.users.show', $u) }}" style="min-width: 0">
                                <span class="avatar">@if ($u->avatarUrl())<img src="{{ $u->avatarUrl() }}" alt="" loading="lazy">@else{{ $u->initial() }}@endif</span>
                                <span><strong>{{ $u->name }}@if ($u->is(auth()->user())) <span class="faint">(you)</span>@endif</strong><span>{{ $u->email }}</span></span>
                            </a>
                        </td>
                        <td><span class="badge badge-{{ $u->role }} no-dot">{{ $u->roleLabel() }}</span></td>
                        <td><span class="badge badge-{{ $u->is_active ? 'active' : 'inactive' }}">{{ $u->is_active ? 'Active' : 'Deactivated' }}</span></td>
                        <td class="mono">{{ $u->posts_count }} <span class="faint">/ {{ $u->comments_count }} {{ Str::plural('comment', $u->comments_count) }}</span></td>
                        <td class="faint nowrap">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}</td>
                        <td class="faint nowrap">{{ $u->created_at->format('j M Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endif
@endsection
