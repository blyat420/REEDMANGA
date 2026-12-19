<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Gate for every /admin route: guests go to the admin login, signed-in readers get 403. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $user->isStaff() || ! $user->is_active) {
            abort(403, 'This account does not have access to the REED admin.');
        }

        return $next($request);
    }
}
