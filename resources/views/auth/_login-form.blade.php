<form method="POST" action="{{ url('/login') }}" novalidate data-validate>
    @csrf
    @if ($errors->any())
        <div class="notice notice-error" role="alert" style="margin-bottom: 20px"><x-icon name="alert" /><p>{{ $errors->first() }}</p></div>
    @endif
    <div class="field @error('email') has-error @enderror">
        <label for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" autofocus
               @error('email') aria-invalid="true" @enderror>
    </div>
    @include('auth._password', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password'])
    <div class="field">
        <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me signed in on this device</label>
    </div>
    <button class="btn btn-primary btn-block" type="submit" data-loading-text>Sign in</button>
    <p class="switch">New to {{ $site['site_name'] }}? <a class="text-link" href="{{ route('register') }}">Create an account</a></p>
</form>
