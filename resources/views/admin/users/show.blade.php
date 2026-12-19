@extends('admin.layout', ['title' => $user->name, 'crumbs' => [['Users', route('admin.users.index')], [$user->name, null]]])

@section('content')
<div class="grid-main">
    <div>
        <section class="card" aria-labelledby="aHeading">
            <div class="card-head">
                <h2 id="aHeading">Account</h2>
                <span class="btns" style="display:flex; gap:6px">
                    <span class="badge badge-{{ $user->role }} no-dot">{{ $user->roleLabel() }}</span>
                    <span class="badge badge-{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Active' : 'Deactivated' }}</span>
                </span>
            </div>
            <div style="display:flex; gap: 16px; align-items:flex-start">
                <span class="avatar" style="width:64px; height:64px; font-size: 1.5rem">@if ($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="">@else{{ $user->initial() }}@endif</span>
                <dl class="meta-list" style="flex:1">
                    <dt>Name</dt><dd>{{ $user->name }}</dd>
                    <dt>Email</dt><dd>{{ $user->email }}</dd>
                    <dt>Bio</dt><dd>{{ $user->bio ?: '—' }}</dd>
                    <dt>Joined</dt><dd>{{ $user->created_at->format('j M Y, H:i') }}</dd>
                    <dt>Last sign-in</dt><dd>{{ $user->last_login_at ? $user->last_login_at->format('j M Y, H:i') : 'Never' }}</dd>
                    <dt>Community</dt><dd>{{ $user->posts_count }} {{ Str::plural('post', $user->posts_count) }}, {{ $user->comments_count }} {{ Str::plural('comment', $user->comments_count) }}</dd>
                </dl>
            </div>
        </section>

        <section class="card" aria-labelledby="pHeading">
            <div class="card-head"><h2 id="pHeading">Recent posts</h2></div>
            @if ($recentPosts->isEmpty())
                <div class="empty">No posts.</div>
            @else
                <ul class="list-plain">
                    @foreach ($recentPosts as $p)
                        <li><a href="{{ route('admin.community.show', $p) }}">{{ Str::limit($p->content, 90) }}</a><span class="nowrap"><span class="badge badge-{{ $p->status }}">{{ \App\Models\CommunityPost::STATUSES[$p->status] }}</span> <span class="faint">{{ $p->created_at->format('j M Y') }}</span></span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div>
        @can('changeRole', $user)
            <section class="card" aria-labelledby="rHeading">
                <div class="card-head"><h2 id="rHeading">Role</h2></div>
                <form method="POST" action="{{ route('admin.users.role', $user) }}" data-confirm="Change the role of {{ $user->name }}? Admin roles can open this dashboard.">
                    @csrf @method('PATCH')
                    <fieldset class="field">
                        <legend class="sr-only">Role</legend>
                        @foreach (\App\Models\User::ROLES as $k => $v)
                            <label class="check" style="margin-bottom: 8px"><input type="radio" name="role" value="{{ $k }}" @checked($user->role === $k)> <span>{{ $v }}<small>{{ ['super_admin' => 'Full access, including settings and staff roles.', 'admin' => 'Manages manga, chapters, genres, homepage and community.', 'user' => 'Reader account with no admin access.'][$k] ?? '' }}</small></span></label>
                        @endforeach
                    </fieldset>
                    <button class="btn btn-primary" type="submit">Change role</button>
                </form>
            </section>
        @endcan

        <section class="card" aria-labelledby="sHeading">
            <div class="card-head"><h2 id="sHeading">Access</h2></div>
            @can('updateStatus', $user)
                <form method="POST" action="{{ route('admin.users.status', $user) }}" @if ($user->is_active) data-confirm="Deactivate {{ $user->name }}? They are signed out and can't sign in until reactivated. Their posts stay visible." @endif>
                    @csrf @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                    <p class="muted" style="margin-bottom: 12px">{{ $user->is_active ? 'Deactivating signs this person out everywhere and blocks sign-in. Nothing is deleted.' : 'This account is deactivated and cannot sign in.' }}</p>
                    <button class="btn {{ $user->is_active ? 'btn-danger' : 'btn-success' }}" type="submit">{{ $user->is_active ? 'Deactivate account' : 'Reactivate account' }}</button>
                </form>
            @else
                <p class="muted">
                    @if ($user->is(auth()->user())) You can't deactivate your own account.
                    @elseif ($user->isSuperAdmin()) This is a super admin account@if (auth()->user()->isSuperAdmin()) and the last active one, so it can't be deactivated@endif.
                    @else Only a super admin can change staff accounts.
                    @endif
                </p>
            @endcan
        </section>
    </div>
</div>
@endsection
