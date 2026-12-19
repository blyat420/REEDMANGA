@extends('layouts.app', ['title' => 'Your profile'])

@section('content')
<div class="container page">
    <div class="page-head"><div><h1>Your profile</h1><p>Your display name, photo and bio appear on your community posts.</p></div></div>

    <div class="profile-grid">
        <aside class="panel profile-side">
            <div class="avatar-preview" data-avatar-preview data-initial="{{ $user->initial() }}">
                @if ($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="Your profile photo" width="160" height="160">@else{{ $user->initial() }}@endif
            </div>
            <strong style="font-family: var(--font-head)">{{ $user->name }}</strong>
            <div class="stats">
                <span><b>{{ $user->posts_count }}</b>{{ Str::plural('post', $user->posts_count) }}</span>
                <span><b>{{ $user->comments_count }}</b>{{ Str::plural('comment', $user->comments_count) }}</span>
            </div>
            <div class="profile-links">
                <a class="btn btn-secondary btn-block" href="{{ route('community', ['view' => 'mine']) }}">My posts</a>
                <a class="btn btn-secondary btn-block" href="{{ route('community', ['view' => 'saved']) }}">Saved posts</a>
                <a class="btn btn-secondary btn-block" href="{{ route('bookmarks') }}">Bookmarks</a>
                @if ($user->isStaff())
                    <a class="btn btn-secondary btn-block" href="{{ route('admin.dashboard') }}">Open the admin</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-danger btn-block" type="submit"><x-icon name="logout" />Sign out</button>
                </form>
            </div>
        </aside>

        <div>
            <section class="panel" aria-labelledby="detailsHeading">
                <h2 id="detailsHeading">Profile details</h2>
                <p>Your email is only used to sign in. It is never shown to other readers.</p>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate data-validate data-profile-form>
                    @csrf
                    @method('PUT')
                    <div class="field @error('avatar') has-error @enderror">
                        <span class="label" id="avatarLabel">Profile photo</span>
                        <div class="form-actions">
                            <label class="btn btn-secondary" for="avatar"><x-icon name="image" />Choose a photo</label>
                            <input class="sr-only" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-hint" data-avatar-input data-max-kb="{{ config('reed.uploads.avatar_max_kb') }}">
                            @if ($user->avatar)
                                <button class="btn btn-danger" type="submit" form="removeAvatar">Remove photo</button>
                            @endif
                        </div>
                        <p class="hint" id="avatar-hint">JPG, PNG or WebP, up to 2 MB. The new photo is saved when you select Save profile.</p>
                        <p class="field-error" data-avatar-error @error('avatar') @else hidden @enderror>@error('avatar'){{ $message }}@enderror</p>
                    </div>
                    <div class="field @error('name') has-error @enderror">
                        <label for="name">Display name</label>
                        <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required minlength="2" maxlength="40" autocomplete="nickname" @error('name') aria-invalid="true" @enderror>
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field @error('email') has-error @enderror">
                        <label for="email">Email</label>
                        <input class="input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" @error('email') aria-invalid="true" @enderror>
                        @error('email')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field @error('bio') has-error @enderror">
                        <div style="display:flex; justify-content:space-between; align-items:baseline">
                            <label for="bio">Bio</label><span class="counter" data-counter-for="bio" aria-live="polite"></span>
                        </div>
                        <textarea class="textarea" id="bio" name="bio" maxlength="500" data-counter="500" placeholder="A line or two about what you like to read">{{ old('bio', $user->bio) }}</textarea>
                        @error('bio')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit" data-loading-text>Save profile</button>
                        <button class="btn btn-ghost" type="reset" data-cancel>Discard changes</button>
                    </div>
                </form>
                @if ($user->avatar)
                    <form id="removeAvatar" method="POST" action="{{ route('profile.avatar.destroy') }}" data-confirm="Remove your profile photo?">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </section>

            <section class="panel" aria-labelledby="passwordHeading">
                <h2 id="passwordHeading">Change password</h2>
                <p>You'll stay signed in on this device after changing it.</p>
                <form method="POST" action="{{ route('profile.password') }}" novalidate data-validate>
                    @csrf
                    @method('PUT')
                    @include('auth._password', ['id' => 'current_password', 'name' => 'current_password', 'label' => 'Current password', 'autocomplete' => 'current-password', 'bag' => 'password'])
                    @include('auth._password', ['id' => 'new_password', 'name' => 'password', 'label' => 'New password', 'autocomplete' => 'new-password', 'bag' => 'password', 'hint' => 'At least 8 characters, with letters and numbers.'])
                    @include('auth._password', ['id' => 'new_password_confirmation', 'name' => 'password_confirmation', 'label' => 'Repeat new password', 'autocomplete' => 'new-password', 'bag' => 'password'])
                    <button class="btn btn-primary" type="submit">Change password</button>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection
