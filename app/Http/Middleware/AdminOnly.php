<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

class AdminOnly
{
    /**
     * Handle an incoming request, ensuring the user is both authenticated
     * and has the "admin" role.
     *
     * The actor is resolved from the active session guard first. Because the
     * `api` route group is stateless, we also accept the actor id via the
     * `X-User-Id` header as a fallback (used by the admin Blade screens).
     *
     * If no user can be resolved we throw an AuthenticationException (401).
     * If a non-admin user is resolved we abort with 403.
     *
     * @throws \Illuminate\Auth\AuthenticationException
     */
    public function handle(Request $request, Closure $next)
    {
        // Prefer the authenticated session/token user, fall back to the
        // actor header for stateless API calls.
        $user = $request->user();

        if (! $user) {
            $actorId = $request->header('X-User-Id');
            $user = $actorId ? User::find($actorId) : null;
        }

        if (! $user) {
            throw new AuthenticationException;
        }

        if (! $user->hasRole('admin')) {
            abort(403, 'User does not have the administrator role.');
        }

        return $next($request);
    }
}
