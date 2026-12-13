<?php

namespace App\Http\Controllers;

use App\Models\DtrEntry;
use App\Models\DtrUpload;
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

            $count = 0;
            foreach ($request->input('rows') as $row) {
                $entry = DtrEntry::firstOrNew(['user_id' => $user->id, 'date' => $row['date']]);
                $entry->fill($this->clean($row));
                $entry->dtr_upload_id = $uploadId ?? $entry->dtr_upload_id;
                $entry->save();
                $count++;
            }

            return $count;
        });

        $month = substr($request->input('rows')[0]['date'], 0, 7);

        return redirect()->route('dashboard', ['month' => $month])
            ->with('status', "Saved {$saved} day(s) to your DTR.");
    }

    public function edit(Request $request, DtrEntry $entry)
    {
        $this->authorizeOwner($request, $entry);

        return view('entries.edit', ['entry' => $entry, 'statuses' => DtrEntry::STATUSES]);
    }

    public function update(Request $request, DtrEntry $entry)
    {
        $this->authorizeOwner($request, $entry);
        $data = $request->validate([
            ...$this->rowRules(),
            'date' => ['required', 'date_format:Y-m-d',
                Rule::unique('dtr_entries')->where('user_id', $entry->user_id)->ignore($entry->id)],
        ]);

        $entry->fill($this->clean($data))->save();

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

    /** Absent days carry no times; a blank late field means "compute from times". */
    private function clean(array $row): array
    {
        $row = array_intersect_key($row, array_flip([
            'date', 'status', 'sched_in', 'sched_out', 'time_in', 'time_out', 'late_minutes', 'remarks',
        ]));
        if (in_array($row['status'] ?? null, DtrEntry::NO_TIME_STATUSES, true)) {
            $row['time_in'] = $row['time_out'] = null;
        }
        $row['late_minutes'] = ($row['late_minutes'] ?? '') === '' ? 0 : (int) $row['late_minutes'];

        return $row;
    }

    private function authorizeOwner(Request $request, DtrEntry $entry): void
    {
        abort_unless($entry->user_id === $request->user()->id, 403);
    }
}
