<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Only lets the listed roles in, e.g. `role:head,coordinator`.
 * Anyone else is sent to their own home page instead of seeing an error.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role ?? 'scholar', $roles, true)) {
            if ($request->expectsJson()) {
                abort(403);
            }

            return redirect()->route('home');
        }

        return $next($request);
    }
}
