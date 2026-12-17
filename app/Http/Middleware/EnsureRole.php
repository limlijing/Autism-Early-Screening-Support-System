<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware(['auth', 'role:parent'])  or  ['auth', 'role:admin']
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        $loginRoute = $role === 'admin' ? 'admin.login' : 'parent.login';

        if (!$user) {
            return redirect()->route($loginRoute);
        }

        $allowed = $role === 'admin' ? $user->isAdmin() : $user->isParent();

        abort_unless($allowed, 403);

        if ($role === 'parent' && !$user->hasVerifiedEmail()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($loginRoute);
        }

        return $next($request);
    }
}
