<?php

namespace App\Http\Controllers;

use App\Models\DutySchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('schedule', [
            'user' => $user,
            'days' => DutySchedule::DAYS,
            'schedule' => $user->scheduleMap(),
            'firstTime' => ! $user->schedule_set_at,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'days' => ['array'],
            'days.*.duty' => ['nullable', 'boolean'],
            'days.*.time_in' => ['nullable', 'required_if:days.*.duty,1', 'date_format:H:i'],
            'days.*.time_out' => ['nullable', 'required_if:days.*.duty,1', 'date_format:H:i'],
        ], [
            'days.*.time_in.required_if' => 'Enter a time in for every duty day.',
            'days.*.time_out.required_if' => 'Enter a time out for every duty day.',
        ]);

        $duty = collect($request->input('days', []))
            ->only(array_keys(DutySchedule::DAYS))
            ->filter(fn ($d) => ! empty($d['duty']));

        foreach ($duty as $day => $d) {
            if (\App\Models\DtrEntry::toMinutes($d['time_out']) <= \App\Models\DtrEntry::toMinutes($d['time_in'])) {
                return back()->withInput()->withErrors([
                    "days.$day.time_out" => DutySchedule::DAYS[$day].': time out must be later than time in.',
                ]);
            }
        }

        $user = $request->user();
        DB::transaction(function () use ($user, $duty) {
            $user->dutySchedules()->delete();
            foreach ($duty as $day => $d) {
                $user->dutySchedules()->create(['day' => $day, 'time_in' => $d['time_in'], 'time_out' => $d['time_out']]);
            }
            $user->forceFill(['schedule_set_at' => now()])->save();
        });

        $msg = $duty->isEmpty()
            ? 'Saved: no duty days set.'
            : 'Weekly schedule saved ('.$duty->count().' duty day'.($duty->count() > 1 ? 's' : '').').';

        return redirect()->route('dashboard')->with('status', $msg);
    }
}
