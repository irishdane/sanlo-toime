<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Sends scholars to the schedule page until they have saved their weekly duty schedule once. */
class EnsureScheduleIsSet
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->schedule_set_at) {
            return redirect()->route('schedule.edit')
                ->with('status', 'Welcome! First, set your weekly duty schedule.');
        }

        return $next($request);
    }
}
