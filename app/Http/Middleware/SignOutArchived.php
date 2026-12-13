<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs out anyone whose account the coordinator archived, even if they were already signed in. */
class SignOutArchived
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->archived_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'This account is archived. Please contact the coordinator.',
            ]);
        }

        return $next($request);
    }
}
