<?php

namespace App\Http\Controllers;

use App\Models\DtrEntry;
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
            'maxTimes' => DtrEntry::MAX_SHIFTS,
        ]);
    }

    /**
     * Form: days[1..7][duty] and days[n][times][k][in|out].
     * A duty day can have up to MAX_SHIFTS duty times (e.g. 08:00–10:00 and 16:00–18:00).
     */
    public function update(Request $request)
    {
        $max = DtrEntry::MAX_SHIFTS;
        $request->validate([
            'days' => ['array'],
            'days.*.duty' => ['nullable', 'boolean'],
            'days.*.times' => ['nullable', 'array', "max:$max"],
            'days.*.times.*.in' => ['nullable', 'date_format:H:i'],
            'days.*.times.*.out' => ['nullable', 'date_format:H:i'],
        ], [
            'days.*.times.max' => "At most $max duty times per day.",
        ]);

        $duty = [];
        foreach (collect($request->input('days', []))->only(array_keys(DutySchedule::DAYS)) as $day => $d) {
            if (empty($d['duty'])) {
                continue;
            }
            $name = DutySchedule::DAYS[$day];
            // Ignore completely blank extra rows; the first time is required.
            $times = collect($d['times'] ?? [[]])->values()
                ->filter(fn ($t, $k) => $k === 0 || ! empty($t['in']) || ! empty($t['out']))
                ->values();

            foreach ($times as $k => $t) {
                if (empty($t['in']) || empty($t['out'])) {
                    return $this->fail("days.$day.times.$k.".(empty($t['in']) ? 'in' : 'out'), "$name: enter both a time in and a time out.");
                }
                if (DtrEntry::toMinutes($t['out']) <= DtrEntry::toMinutes($t['in'])) {
                    return $this->fail("days.$day.times.$k.out", "$name: time out must be later than time in.");
                }
            }

            $sorted = $times->sortBy(fn ($t) => DtrEntry::toMinutes($t['in']))->values();
            for ($k = 1; $k < $sorted->count(); $k++) {
                if (DtrEntry::toMinutes($sorted[$k]['in']) < DtrEntry::toMinutes($sorted[$k - 1]['out'])) {
                    return $this->fail("days.$day.times.$k.in", "$name: the duty times overlap ({$sorted[$k - 1]['in']}–{$sorted[$k - 1]['out']} and {$sorted[$k]['in']}–{$sorted[$k]['out']}).");
                }
            }
            $duty[$day] = $sorted;
        }

        $user = $request->user();
        DB::transaction(function () use ($user, $duty) {
            $user->dutySchedules()->delete();
            foreach ($duty as $day => $times) {
                foreach ($times as $t) {
                    $user->dutySchedules()->create(['day' => $day, 'time_in' => $t['in'], 'time_out' => $t['out']]);
                }
            }
            $user->forceFill(['schedule_set_at' => now()])->save();
        });

        $count = count($duty);
        $msg = $count === 0
            ? 'Saved: no duty days set.'
            : "Weekly schedule saved ($count duty day".($count > 1 ? 's' : '').').';

        return redirect()->route('dashboard')->with('status', $msg);
    }

    private function fail(string $field, string $message)
    {
        return back()->withInput()->withErrors([$field => $message]);
    }
}
