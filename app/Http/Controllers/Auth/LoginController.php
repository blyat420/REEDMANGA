<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->authenticate($request, staffOnly: false);

        return redirect()->intended(route('home'))->with('toast', 'Welcome back, '.$request->user()->name.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $wasAdmin = $request->is('admin/*') || $request->input('from') === 'admin';

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $wasAdmin
            ? redirect()->route('admin.login')->with('status', 'You have been signed out.')
            : redirect()->route('home')->with('toast', 'You have been signed out.');
    }

    /**
     * Shared by the reader login and the admin login.
     * Errors are deliberately generic so they don't reveal which emails have accounts.
     */
    protected function authenticate(Request $request, bool $staffOnly): void
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'Enter the email address you signed up with.',
            'email.email' => 'Enter a valid email address, like name@example.com.',
            'password.required' => 'Enter your password.',
        ]);

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'That email and password don\'t match an account. Check both and try again.',
            ]);
        }

        $user = Auth::user();

        if (! $user->is_active || ($staffOnly && ! $user->isStaff())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => ! $user->is_active
                    ? 'This account has been deactivated.'
                    : 'This account doesn\'t have access to the REED admin. Use the reader sign-in instead.',
            ]);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
    }
}
