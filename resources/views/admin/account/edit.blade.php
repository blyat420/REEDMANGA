@extends('admin.layout', ['title' => 'Admin account', 'crumbs' => [['Admin account', null]]])

@section('content')
<div class="grid-2" style="max-width: 1000px">
    <form method="POST" action="{{ route('admin.account.update') }}" class="card" novalidate data-dirty-form>
        @csrf @method('PUT')
        <div class="card-head"><h2>Your details</h2><span class="badge badge-{{ $user->role }} no-dot">{{ $user->roleLabel() }}</span></div>
        <div class="field @error('name') has-error @enderror">
            <label for="name">Name</label>
            <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required minlength="2" maxlength="40" autocomplete="name">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field @error('email') has-error @enderror">
            <label for="email">Email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
            <p class="hint">You sign in with this address.</p>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <p class="faint" style="margin-bottom: 14px">Last sign-in: {{ $user->last_login_at ? $user->last_login_at->format('j M Y, H:i') : 'unknown' }}. Your profile photo and bio are set on the <a class="link" href="{{ route('profile') }}">public profile page</a>.</p>
        <div class="form-actions">
            <button class="btn btn-secondary" type="reset" data-cancel disabled>Discard</button>
            <button class="btn btn-primary" type="submit" data-loading>Save details</button>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.account.password') }}" class="card" novalidate>
        @csrf @method('PUT')
        <div class="card-head"><h2>Change password</h2></div>
        @foreach ([['current_password', 'Current password', 'current-password'], ['password', 'New password', 'new-password'], ['password_confirmation', 'Repeat new password', 'new-password']] as [$name, $label, $ac])
            <div class="field @error($name, 'password') has-error @enderror">
                <label for="{{ $name }}">{{ $label }}</label>
                <div class="password-wrap">
                    <input class="input" id="{{ $name }}" type="password" name="{{ $name }}" required maxlength="255" autocomplete="{{ $ac }}">
                    <button class="reveal" type="button" data-reveal="{{ $name }}" aria-pressed="false" aria-label="Show password"><x-icon name="eye" /></button>
                </div>
                @if ($name === 'password')<p class="hint">At least 8 characters, with letters and numbers.</p>@endif
                @error($name, 'password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <button class="btn btn-primary" type="submit">Change password</button>
    </form>
</div>
@endsection
