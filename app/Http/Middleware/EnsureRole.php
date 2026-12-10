<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deny by default: the route opens only to active users holding one of the
 * listed roles. Usage: ->middleware('role:committee,admin').
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        if ($user === null || ! $user->is_active || ! $user->hasRole(...$allowed)) {
            abort(403);
        }

        return $next($request);
    }
}
