<?php

namespace App\Http\Controllers;

use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->loadCount(['posts', 'comments']);

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:40', 'regex:/^[\pL\pN _.\-]+$/u'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:500'],
            'avatar' => ImageStore::rules(config('reed.uploads.avatar_max_kb')),
        ], [
            'name.regex' => 'Use letters, numbers, spaces, dots, dashes or underscores.',
            'email.unique' => 'Another account already uses this email.',
            'avatar.max' => 'The photo must be 2 MB or smaller.',
            'avatar.mimes' => 'Use a JPG, PNG or WebP image.',
            'avatar.mimetypes' => 'Use a JPG, PNG or WebP image.',
        ]);

        $user->fill([
            'name' => trim($data['name']),
            'email' => $data['email'],
            'bio' => isset($data['bio']) ? trim($data['bio']) : null,
        ]);

        if ($request->hasFile('avatar')) {
            $old = $user->avatar;
            $stored = ImageStore::store($request->file('avatar'), 'avatars/'.$user->id);
            $user->avatar = $stored['path'];
            ImageStore::delete($old);
        }

        $user->save();

        return redirect()->route('profile')->with('toast', 'Profile saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.current_password' => 'Your current password is not correct.',
            'password.different' => 'Choose a password that is different from your current one.',
        ]);

        $request->user()->update(['password' => $request->input('password')]);
        $request->session()->regenerate();

        return redirect()->route('profile')->with('toast', 'Password changed.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        ImageStore::delete($user->avatar);
        $user->forceFill(['avatar' => null])->save();

        return redirect()->route('profile')->with('toast', 'Profile photo removed.');
    }
}
