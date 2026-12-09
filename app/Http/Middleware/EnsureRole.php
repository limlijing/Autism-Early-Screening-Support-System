<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware(['auth', 'role:parent'])  or  ['auth', 'role:admin']
 *
 * Replaces the old $_SESSION["user_type"] checks. Also signs out accounts that
 * were deactivated (or, for parents, are not email-verified) after logging in.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        $loginRoute = $role === 'admin' ? 'admin.login' : 'parent.login';

        if (!$user || !$user->is_active
            || ($role === 'parent' && !$user->hasVerifiedEmail())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($loginRoute);
        }

        $allowed = $role === 'admin' ? $user->isAdmin() : $user->isParent();

        abort_unless($allowed, 403);

        return $next($request);
    }
}
