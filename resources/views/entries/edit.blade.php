@extends('layouts.app')
@section('title', 'Edit entry · Scholar DTR')
@section('content')
<div class="max-w-lg bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <h1 class="text-lg font-bold mb-4">Edit {{ $entry->dateCarbon()->format('D, M j, Y') }}</h1>
    <form method="POST" action="{{ route('entries.update', $entry) }}" class="space-y-4">@csrf @method('PUT')
        <div class="grid grid-cols-2 gap-3">
            <label class="block text-sm">Date
                <input type="date" name="date" value="{{ old('date', $entry->date) }}" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
            <label class="block text-sm">Status
                <select name="status" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $entry->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">Scheduled in
                <input type="time" name="sched_in" value="{{ old('sched_in', $entry->sched_in) }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
            <label class="block text-sm">Scheduled out
                <input type="time" name="sched_out" value="{{ old('sched_out', $entry->sched_out) }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
            <label class="block text-sm">Actual time in
                <input type="time" name="time_in" value="{{ old('time_in', $entry->time_in) }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
            <label class="block text-sm">Actual time out
                <input type="time" name="time_out" value="{{ old('time_out', $entry->time_out) }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
            </label>
        </div>
        <label class="block text-sm">Late minutes <span class="text-slate-400">(only used when there is no time in — otherwise computed)</span>
            <input type="number" min="0" name="late_minutes" value="{{ old('late_minutes', $entry->late_minutes) }}" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <label class="block text-sm">Remarks
            <input name="remarks" value="{{ old('remarks', $entry->remarks) }}" placeholder="e.g. swapped with Juan, class conflict" class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2">
        </label>
        <div class="flex gap-2">
            <button class="rounded-lg bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 font-semibold">Save</button>
            <a href="{{ route('dashboard', ['month' => substr($entry->date, 0, 7)]) }}" class="rounded-lg border border-slate-300 px-4 py-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
