<?php

namespace App\Http\Controllers;

use App\Models\DtrEntry;
use App\Models\DtrUpload;
use App\Models\User;
use App\Services\DtrReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use RuntimeException;

class DtrEntryController extends Controller
{
    private function rowRules(string $prefix = ''): array
    {
        return [
            $prefix.'date' => ['required', 'date_format:Y-m-d'],
            $prefix.'shift' => ['nullable', 'integer', 'min:1', 'max:'.DtrEntry::MAX_SHIFTS],
            $prefix.'status' => ['required', Rule::in(array_keys(DtrEntry::STATUSES))],
            $prefix.'sched_in' => ['nullable', 'date_format:H:i'],
            $prefix.'sched_out' => ['nullable', 'date_format:H:i'],
            $prefix.'time_in' => ['nullable', 'date_format:H:i'],
            $prefix.'time_out' => ['nullable', 'date_format:H:i'],
            $prefix.'late_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            $prefix.'remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** Manual typing + scan page. */
    public function create(Request $request)
    {
        return view('entries.create', [
            'user' => $request->user(),
            'statuses' => DtrEntry::STATUSES,
            'aiReader' => DtrReader::configured(),
        ]);
    }

    /**
     * Reads a DTR photo with the AI reader and returns rows for the scholar to review.
     * Nothing is saved here; the photo is only stored when the form is submitted.
     */
    public function read(Request $request, DtrReader $reader)
    {
        if (! DtrReader::configured()) {
            return response()->json(['message' => 'The AI reader is not set up.', 'fallback' => true], 503);
        }

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        // Protect the free daily quota: a few reads per scholar per day is plenty for a monthly sheet.
        $key = 'dtr-read:'.$request->user()->id;
        $limit = (int) config('services.gemini.daily_limit', 10);
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return response()->json(['message' => "You've used today's {$limit} AI reads. Try again tomorrow, or type the days."], 429);
        }
        RateLimiter::hit($key, 86400);

        $file = $request->file('image');
        try {
            return response()->json($reader->read($file->get(), $file->getMimeType()));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    /** Saves a whole batch of rows (typed or read from a scan). Existing dates are overwritten. */
    public function store(Request $request)
    {
        $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:62'],
            'scan' => ['nullable', 'image', 'max:10240'],
            ...$this->rowRules('rows.*.'),
        ], [
            'rows.required' => 'Add at least one day to your DTR.',
        ]);

        $user = $request->user();

        $saved = DB::transaction(function () use ($request, $user) {
            $uploadId = null;
            if ($request->hasFile('scan')) {
                $file = $request->file('scan');
                $uploadId = DtrUpload::create([
                    'user_id' => $user->id,
                    'path' => $file->store('dtr-uploads/'.$user->id),
                    'original_name' => $file->getClientOriginalName(),
                ])->id;
            }

            $dates = [];
            foreach ($request->input('rows') as $row) {
                // One row per duty time: the 2nd duty of a day (e.g. 4–6pm) is shift 2.
                $entry = DtrEntry::firstOrNew(['user_id' => $user->id, 'date' => $row['date'], 'shift' => (int) ($row['shift'] ?? 1) ?: 1]);
                $entry->fill($this->clean($row));
                $this->keepScheduleOnAbsence($entry, $user);
                $entry->dtr_upload_id = $uploadId ?? $entry->dtr_upload_id;
                $entry->save();
                $dates[$row['date']] = true;
            }

            return count($dates);
        });

        $month = substr($request->input('rows')[0]['date'], 0, 7);

        return redirect()->route('dashboard', ['month' => $month])
            ->with('status', "Saved {$saved} day(s) to your DTR.");
    }

    public function edit(Request $request, DtrEntry $entry)
    {
        $this->authorizeOwner($request, $entry);

        // The other duty times saved for the same day (e.g. 8–10am and 4–6pm).
        $sameDay = DtrEntry::where('user_id', $entry->user_id)->where('date', $entry->date)->orderBy('shift')->get();
        $nextShift = collect(range(1, DtrEntry::MAX_SHIFTS))->diff($sameDay->pluck('shift'))->first();

        // Suggest that duty's time from My Schedule, if there is one; the scholar can change it.
        $day = \Illuminate\Support\Carbon::parse($entry->date)->dayOfWeekIso;
        $suggest = $nextShift ? ($entry->user->scheduleMap()[$day][$nextShift - 1] ?? null) : null;

        return view('entries.edit', [
            'entry' => $entry,
            'statuses' => DtrEntry::STATUSES,
            'sameDay' => $sameDay,
            'nextShift' => $nextShift,
            'suggest' => $suggest,
        ]);
    }

    /**
     * Adds another duty time on the same day as $entry, with whatever times the scholar
     * had that day. The weekly schedule is not changed (a one-day split like 8–10am, 4–6pm).
     */
    public function addDuty(Request $request, DtrEntry $entry)
    {
        $this->authorizeOwner($request, $entry);

        $used = DtrEntry::where('user_id', $entry->user_id)->where('date', $entry->date)->pluck('shift');
        $shift = collect(range(1, DtrEntry::MAX_SHIFTS))->diff($used)->first();
        if (! $shift) {
            return back()->withErrors(['duty' => 'A day can have at most '.DtrEntry::MAX_SHIFTS.' duty times.']);
        }

        $noTime = in_array($request->input('duty_status'), DtrEntry::NO_TIME_STATUSES, true);
        $data = $request->validate([
            'duty_status' => ['required', Rule::in(array_keys(DtrEntry::STATUSES))],
            'duty_sched_in' => [$noTime ? 'nullable' : 'required', 'date_format:H:i'],
            'duty_sched_out' => [$noTime ? 'nullable' : 'required', 'date_format:H:i', 'after:duty_sched_in'],
            'duty_time_in' => ['nullable', 'date_format:H:i'],
            'duty_time_out' => ['nullable', 'date_format:H:i'],
            'duty_remarks' => ['nullable', 'string', 'max:255'],
        ], [
            'duty_sched_in.required' => 'Enter the scheduled time in for this duty.',
            'duty_sched_out.required' => 'Enter the scheduled time out for this duty.',
            'duty_sched_out.after' => 'The scheduled time out must be later than the time in.',
        ]);

        $new = new DtrEntry(['user_id' => $entry->user_id, 'date' => $entry->date, 'shift' => $shift]);
        $new->user_id = $entry->user_id;
        $new->fill($this->clean([
            'status' => $data['duty_status'],
            'sched_in' => $data['duty_sched_in'] ?? null,
            'sched_out' => $data['duty_sched_out'] ?? null,
            'time_in' => $data['duty_time_in'] ?? null,
            'time_out' => $data['duty_time_out'] ?? null,
            'remarks' => $data['duty_remarks'] ?? null,
        ]));
        $this->keepScheduleOnAbsence($new, $entry->user);
        $new->save();

        return redirect()->route('entries.edit', $entry)
            ->with('status', 'Added the '.$new->shiftLabel().' duty for '.$entry->dateCarbon()->format('D, M j').'.');
    }

    public function update(Request $request, DtrEntry $entry)
    {
        $this->authorizeOwner($request, $entry);
        $data = $request->validate([
            ...$this->rowRules(),
            'date' => ['required', 'date_format:Y-m-d',
                Rule::unique('dtr_entries')->where('user_id', $entry->user_id)
                    ->where('shift', (int) $request->input('shift', $entry->shift) ?: 1)->ignore($entry->id)],
        ], [
            'date.unique' => 'You already have an entry for that duty on that date. Pick another date or duty (1st, 2nd, 3rd).',
        ]);

        $entry->fill($this->clean($data));
        $this->keepScheduleOnAbsence($entry, $entry->user);
        $entry->save();

        return redirect()->route('dashboard', ['month' => substr($entry->date, 0, 7)])
            ->with('status', 'Entry updated.');
    }

    public function destroy(Request $request, DtrEntry $entry)
    {
        $this->authorizeOwner($request, $entry);
        $month = substr($entry->date, 0, 7);
        $entry->delete();

        return redirect()->route('dashboard', ['month' => $month])->with('status', 'Entry deleted.');
    }

    /**
     * An absent duty time still needs its scheduled time: when the scholar came in for another
     * duty that day, the missed one counts as undertime. The form sends no times for absences,
     * so take them from the weekly schedule (e.g. Monday's 2nd duty = 16:00–18:00).
     */
    private function keepScheduleOnAbsence(DtrEntry $entry, User $user): void
    {
        if ($entry->status !== 'absent' || ($entry->sched_in && $entry->sched_out)) {
            return;
        }
        $day = \Illuminate\Support\Carbon::parse($entry->date)->dayOfWeekIso;
        $time = $user->scheduleMap()[$day][($entry->shift ?: 1) - 1] ?? null;
        if ($time) {
            $entry->sched_in = $time['in'];
            $entry->sched_out = $time['out'];
        }
    }

    /** Absent days carry no times; a blank late field means "compute from times". */
    private function clean(array $row): array
    {
        $row = array_intersect_key($row, array_flip([
            'date', 'shift', 'status', 'sched_in', 'sched_out', 'time_in', 'time_out', 'late_minutes', 'remarks',
        ]));
        if (in_array($row['status'] ?? null, DtrEntry::NO_TIME_STATUSES, true)) {
            $row['time_in'] = $row['time_out'] = null;
        }
        $row['late_minutes'] = ($row['late_minutes'] ?? '') === '' ? 0 : (int) $row['late_minutes'];
        if (array_key_exists('shift', $row)) {
            $row['shift'] = (int) $row['shift'] ?: 1;
        }

        return $row;
    }

    private function authorizeOwner(Request $request, DtrEntry $entry): void
    {
        abort_unless($entry->user_id === $request->user()->id, 403);
    }
}
