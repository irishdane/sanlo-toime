<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Sends scholars to the schedule page until they have saved their weekly duty schedule once. */
class EnsureScheduleIsSet
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->schedule_set_at) {
            return redirect()->route('schedule.edit')
                ->with('status', 'Welcome! First, set your weekly duty schedule.');
        }

        // Scholars who signed up before sections existed choose theirs once.
        if ($user && ! $user->section_id) {
            return redirect()->route('profile')
                ->with('status', 'Please choose the library section where you render duty.');
        }

        return $next($request);
    }
}
