<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_keys(User::ROLES))],
            'state' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $q = trim($filters['q'] ?? '');

        $users = User::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => Like::orWhere(Like::where($x, 'name', $q), 'email', $q)))
            ->when($filters['role'] ?? null, fn ($w, $r) => $w->where('role', $r))
            ->when($filters['state'] ?? null, fn ($w, $s) => $w->where('is_active', $s === 'active'))
            ->withCount(['posts', 'comments'])
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function show(User $user): View
    {
        Gate::authorize('view', $user);
        $user->loadCount(['posts', 'comments']);
        $recentPosts = $user->posts()->latest()->take(5)->get(['id', 'content', 'status', 'created_at']);

        return view('admin.users.show', compact('user', 'recentPosts'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('updateStatus', $user);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        $user->is_active = (bool) $data['is_active'];
        $user->save();

        if (! $user->is_active && config('session.driver') === 'database') {
            // End the account's sessions straight away. (EnsureAccountActive also signs it out on its next request.)
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        ActivityLog::record($user->is_active ? 'user.activated' : 'user.deactivated', ($user->is_active ? 'Activated' : 'Deactivated').' account '.$user->email, $user);

        return back()->with('status', $user->name.' is now '.($user->is_active ? 'active' : 'deactivated').'.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('changeRole', $user);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);

        $from = $user->role;
        $user->role = $data['role'];
        $user->save();
        ActivityLog::record('user.role_changed', 'Changed role of '.$user->email.' from '.(User::ROLES[$from] ?? $from).' to '.User::ROLES[$user->role], $user, ['from' => $from, 'to' => $user->role]);

        return back()->with('status', $user->name.' is now '.User::ROLES[$user->role].'.');
    }
}
