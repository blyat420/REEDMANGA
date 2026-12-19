<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin sign in | {{ $site['site_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<main class="auth-page">
    <div class="auth-box">
        <span class="logo">{{ $site['site_name'] }}</span>
        <h1>Sign in to the admin</h1>
        <p>For REED editors and administrators.</p>

        @if (session('status'))
            <div class="alert alert-success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
        @endif

        <form method="POST" action="{{ url('/admin/login') }}" data-submit-once>
            @csrf
            <div class="field @error('email') has-error @enderror">
                <label for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" autofocus @error('email') aria-invalid="true" @enderror>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="password-wrap">
                    <input class="input" id="password" type="password" name="password" required maxlength="255" autocomplete="current-password">
                    <button class="reveal" type="button" data-reveal="password" aria-pressed="false" aria-label="Show password"><x-icon name="eye" /></button>
                </div>
            </div>
            <div class="field">
                <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
            </div>
            <button class="btn btn-primary" type="submit">Sign in</button>
        </form>
        <p class="auth-foot">Not an editor? <a class="link" href="{{ route('login') }}">Reader sign in</a></p>
    </div>
</main>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}" defer></script>
</body>
</html>
