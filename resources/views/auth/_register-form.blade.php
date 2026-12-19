<form method="POST" action="{{ url('/register') }}" novalidate data-validate>
    @csrf
    @if ($errors->any())
        <div class="notice notice-error" role="alert" style="margin-bottom: 20px"><x-icon name="alert" /><p>Check the highlighted fields and try again.</p></div>
    @endif
    <div class="field @error('name') has-error @enderror">
        <label for="name">Display name</label>
        <input class="input" id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="nickname" required minlength="2" maxlength="40" aria-describedby="name-hint" @error('name') aria-invalid="true" @enderror>
        <p class="hint" id="name-hint">Shown on your community posts. 2–40 characters.</p>
        @error('name')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="field @error('email') has-error @enderror">
        <label for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" @error('email') aria-invalid="true" @enderror>
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    @include('auth._password', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'autocomplete' => 'new-password', 'hint' => 'At least 8 characters, with letters and numbers.', 'describedby' => 'password-hint'])
    @include('auth._password', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Repeat password', 'autocomplete' => 'new-password'])
    <div class="field @error('terms') has-error @enderror">
        <label class="check"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> <span>I agree to the <a class="text-link" href="{{ route('terms') }}" target="_blank">terms</a> and have read the <a class="text-link" href="{{ route('privacy') }}" target="_blank">privacy notice</a>.</span></label>
        @error('terms')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <button class="btn btn-primary btn-block" type="submit" data-loading-text>Create account</button>
    <p class="switch">Already have an account? <a class="text-link" href="{{ route('login') }}">Sign in</a></p>
</form>
